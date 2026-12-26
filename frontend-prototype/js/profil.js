(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function renderProfilePage() {
    const pageRoot = document.getElementById("profil-page-root");
    if (!pageRoot || !BEM_PORTAL.DATA) return;

    const data = BEM_PORTAL.DATA;
    const identity = data.CABINET_IDENTITY;

    const introEl = document.getElementById("profil-intro-text");
    const cabinetNameEl = document.getElementById("cabinet-name");
    const cabinetPeriodEl = document.getElementById("cabinet-period");

    if (introEl) introEl.textContent = identity.pengenalan;
    if (cabinetNameEl) cabinetNameEl.textContent = identity.nama_kabinet;
    if (cabinetPeriodEl) cabinetPeriodEl.textContent = identity.periode;

    // Vision & Mission (handles edited/unpublished content gracefully)
    const visiMisi = data.getProfilByKategori("visi_misi");
    const visiRec = visiMisi.find(function (item) {
      return item.id_profil === 10 || /visi/i.test(item.judul);
    });
    const misiRec = visiMisi.find(function (item) {
      return item.id_profil === 11 || /misi/i.test(item.judul);
    });

    const visiTitle = document.getElementById("visi-title");
    const visiText = document.getElementById("visi-text");
    const misiList = document.getElementById("misi-list");

    if (visiRec && visiTitle && visiText) {
      visiTitle.textContent = visiRec.isi_konten;
      visiText.textContent = visiRec.ringkasan || "";
    } else if (visiTitle && visiText) {
      visiTitle.textContent = "Visi Belum Diterbitkan";
      visiText.textContent = "";
    }

    if (misiList) {
      misiList.innerHTML = "";
      if (misiRec) {
        const pts =
          Array.isArray(misiRec.misi_list) && misiRec.misi_list.length > 0
            ? misiRec.misi_list
            : String(misiRec.isi_konten || "")
                .split("\n")
                .map(function (line) {
                  return line.replace(/^\d+\.\s*/, "").trim();
                })
                .filter(Boolean);
        pts.forEach(function (point) {
          const li = document.createElement("li");
          li.textContent = point;
          misiList.appendChild(li);
        });
      } else {
        const li = document.createElement("li");
        li.textContent = "Misi belum diterbitkan.";
        misiList.appendChild(li);
      }
    }

    // Organizational structure groups
    const members = data.getProfilByKategori("struktur_kabinet");
    const structureEl = document.getElementById("org-structure-list");
    if (structureEl) {
      structureEl.innerHTML = "";
      const groups = ["Pimpinan Inti", "Administrasi & Keuangan", "Kementerian"];
      groups.forEach(function (groupName) {
        const groupMembers = members.filter(function (m) {
          return m.kelompok_struktur === groupName;
        });
        if (groupMembers.length === 0) return;

        const box = document.createElement("div");
        box.className = "structure-group";

        const h4 = document.createElement("h3");
        h4.textContent = groupName;
        box.appendChild(h4);

        const ul = document.createElement("ul");
        groupMembers.forEach(function (m) {
          const li = document.createElement("li");
          li.textContent = m.judul;
          ul.appendChild(li);
        });
        box.appendChild(ul);
        structureEl.appendChild(box);
      });

      if (structureEl.children.length === 0) {
        const emptyP = document.createElement("p");
        emptyP.textContent = "Daftar struktur kabinet belum diterbitkan.";
        structureEl.appendChild(emptyP);
      }
    }

    // Cabinet member cards
    const cabinetGrid = document.getElementById("profil-cabinet-grid");
    if (cabinetGrid) {
      cabinetGrid.innerHTML = "";
      members.forEach(function (member) {
        const card = document.createElement("article");
        card.className = "cabinet-card";

        const avatar = document.createElement("div");
        avatar.className = "avatar-initials";
        avatar.setAttribute("aria-hidden", "true");
        avatar.textContent = member.inisial || "BM";

        const title = document.createElement("h3");
        title.textContent = member.judul;

        const division = document.createElement("p");
        division.textContent = member.divisi || "";

        const desc = document.createElement("small");
        desc.textContent = member.isi_konten;

        card.append(avatar, title, division, desc);
        cabinetGrid.appendChild(card);
      });
    }

    // Contact info
    const contactRec = data.getProfilByKategori("kontak")[0];
    if (contactRec) {
      const addrEl = document.getElementById("contact-address");
      const emailEl = document.getElementById("contact-email");
      const hoursEl = document.getElementById("contact-hours");
      const noteEl = document.getElementById("contact-note");

      if (addrEl) addrEl.textContent = contactRec.alamat;
      if (emailEl) emailEl.textContent = contactRec.email_demo;
      if (hoursEl) hoursEl.textContent = contactRec.jam_layanan;
      if (noteEl) noteEl.textContent = contactRec.isi_konten;
    }
  }

  document.addEventListener("DOMContentLoaded", renderProfilePage);
})(window);
