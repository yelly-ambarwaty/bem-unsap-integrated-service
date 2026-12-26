(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initHomePage() {
    if (!BEM_PORTAL.DATA || !BEM_PORTAL.UI) return;

    const data = BEM_PORTAL.DATA;
    const ui = BEM_PORTAL.UI;
    const initialTemplates = data.INFORMASI_RUANGAN || [];
    let activeFacultyId = initialTemplates.length > 0 ? initialTemplates[0].id_info : null;

    // 1. Profile Summary (hydrated dynamically from shared store so Admin updates reflect immediately)
    const identity = data.CABINET_IDENTITY;
    const introEl = document.getElementById("home-profil-intro");
    if (introEl && identity && identity.pengenalan) {
      introEl.textContent = identity.pengenalan;
    }

    const visiMisi = data.getProfilByKategori("visi_misi");
    const visiRec = visiMisi.find(function (item) {
      return item.id_profil === 10 || /visi/i.test(item.judul);
    });
    const misiRec = visiMisi.find(function (item) {
      return item.id_profil === 11 || /misi/i.test(item.judul);
    });

    const visiTitleEl = document.getElementById("home-visi-title");
    const visiTextEl = document.getElementById("home-visi-text");
    const misiListEl = document.getElementById("home-misi-list");

    if (visiRec && visiTitleEl && visiTextEl) {
      visiTitleEl.textContent = visiRec.isi_konten;
      visiTextEl.textContent = visiRec.ringkasan || "";
    }
    if (misiRec && misiListEl) {
      misiListEl.innerHTML = "";
      const points = Array.isArray(misiRec.misi_list) && misiRec.misi_list.length > 0
        ? misiRec.misi_list
        : String(misiRec.isi_konten || "")
            .split("\n")
            .map(function (line) {
              return line.replace(/^\d+\.\s*/, "").trim();
            })
            .filter(Boolean);
      points.forEach(function (pt) {
        const li = document.createElement("li");
        li.textContent = pt;
        misiListEl.appendChild(li);
      });
    }

    const contactRec = data.getProfilByKategori("kontak")[0];
    if (contactRec) {
      const cTitle = document.getElementById("home-contact-title");
      const cAddr = document.getElementById("home-contact-address");
      const cEmail = document.getElementById("home-contact-email");
      const cHours = document.getElementById("home-contact-hours");
      const cNote = document.getElementById("home-contact-note");
      if (cTitle) cTitle.textContent = contactRec.judul;
      if (cAddr) cAddr.textContent = contactRec.alamat || "-";
      if (cEmail) cEmail.textContent = contactRec.email_demo || "-";
      if (cHours) cHours.textContent = contactRec.jam_layanan || "-";
      if (cNote) cNote.textContent = contactRec.isi_konten || "";
    }

    function activateProfileTab(targetKey) {
      const tabBtns = document.querySelectorAll("[data-profile-tab]");
      const panels = document.querySelectorAll("#profil [role='tabpanel']");

      tabBtns.forEach(function (btn) {
        const isMatch = btn.getAttribute("data-profile-tab") === targetKey;
        btn.classList.toggle("is-active", isMatch);
        btn.setAttribute("aria-selected", String(isMatch));
      });

      panels.forEach(function (panel) {
        const isMatch = panel.id === "panel-" + targetKey;
        panel.classList.toggle("is-active", isMatch);
        panel.hidden = !isMatch;
      });
    }

    document.querySelectorAll("[data-profile-tab]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        activateProfileTab(btn.getAttribute("data-profile-tab"));
      });
    });

    document.querySelectorAll("[data-open-contact]").forEach(function (link) {
      link.addEventListener("click", function () {
        activateProfileTab("kontak");
      });
    });

    const cabinetGrid = document.getElementById("cabinet-grid");
    if (cabinetGrid) {
      cabinetGrid.innerHTML = "";
      data.getProfilByKategori("struktur_kabinet").slice(0, 4).forEach(function (member) {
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

        const note = document.createElement("small");
        note.textContent = member.isi_konten;

        card.append(avatar, title, division, note);
        cabinetGrid.appendChild(card);
      });
    }

    // 2. Homepage News Preview
    const newsGrid = document.getElementById("news-grid");

    function renderHomeNews(categoryFilter) {
      if (!newsGrid) return;
      newsGrid.innerHTML = "";
      const allNews = data.getNewsSorted();

      const items = (
        categoryFilter === "Semua"
          ? allNews
          : allNews.filter(function (item) {
              return item.kategori_berita === categoryFilter;
            })
      ).slice(0, 3);

      if (items.length === 0) {
        const empty = document.createElement("p");
        empty.textContent = "Belum ada berita terbit untuk kategori ini.";
        newsGrid.appendChild(empty);
        return;
      }

      items.forEach(function (item) {
        const card = document.createElement("article");
        card.className = "news-card";

        const top = document.createElement("div");
        top.className = "news-card__top";

        const badge = document.createElement("span");
        badge.className = "badge badge--navy";
        badge.textContent = item.kategori_berita;

        const date = document.createElement("span");
        date.className = "news-card__date";
        date.textContent = item.tgl_publikasi_display;

        top.append(badge, date);

        const title = document.createElement("h3");
        title.textContent = item.judul;

        const excerpt = document.createElement("p");
        excerpt.textContent = item.ringkasan;

        const link = document.createElement("a");
        link.href = "pages/detail-berita.html?id=" + encodeURIComponent(item.id_profil);
        link.className = "btn btn--ghost-dark btn--sm";
        link.textContent = "Baca Selengkapnya";

        card.append(top, title, excerpt, link);
        newsGrid.appendChild(card);
      });
    }

    const newsButtons = document.querySelectorAll("[data-news-filter]");
    newsButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        const category = btn.getAttribute("data-news-filter");
        newsButtons.forEach(function (b) {
          b.classList.toggle("is-active", b === btn);
        });
        renderHomeNews(category);
      });
    });

    renderHomeNews("Semua");

    // 3. Homepage Agenda Preview
    const agendaList = document.getElementById("agenda-list");

    function renderHomeAgenda(monthFilter) {
      if (!agendaList) return;
      agendaList.innerHTML = "";
      const allAgenda = data.getAgendaSorted();

      const items = (
        monthFilter === "Semua"
          ? allAgenda
          : allAgenda.filter(function (item) {
              return ui.getMonthYearFilterLabel(item.tanggal_agenda) === monthFilter;
            })
      ).slice(0, 3);

      if (items.length === 0) {
        const empty = document.createElement("p");
        empty.textContent = "Belum ada agenda terbit pada periode ini.";
        agendaList.appendChild(empty);
        return;
      }

      items.forEach(function (item) {
        const row = document.createElement("article");
        row.className = "agenda-item";

        const dateBox = document.createElement("div");
        dateBox.className = "agenda-date";
        const dayEl = document.createElement("strong");
        dayEl.textContent = (item.tanggal_agenda || "").split("-")[2] || "--";
        const monthEl = document.createElement("span");
        monthEl.textContent = ui.getShortMonthLabel(item.tanggal_agenda);
        dateBox.append(dayEl, monthEl);

        const body = document.createElement("div");
        body.className = "agenda-body";
        const title = document.createElement("h3");
        title.textContent = item.judul;
        const desc = document.createElement("p");
        desc.textContent = item.isi_konten;

        const meta = document.createElement("div");
        meta.className = "agenda-meta";
        meta.textContent = item.waktu_pelaksanaan + "  •  " + item.lokasi + "  •  " + item.penyelenggara;

        body.append(title, desc, meta);

        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn--navy btn--sm";
        btn.textContent = "Detail Agenda";
        btn.addEventListener("click", function () {
          ui.openDetailModal(
            "Kalender Proker · " + ui.formatIndonesianDate(item.tanggal_agenda),
            item.judul,
            item.isi_konten +
              "\n\nWaktu: " +
              item.waktu_pelaksanaan +
              "\nLokasi: " +
              item.lokasi +
              "\nPenyelenggara: " +
              item.penyelenggara,
            false
          );
        });

        row.append(dateBox, body, btn);
        agendaList.appendChild(row);
      });
    }

    const agendaFilterBar = document.querySelector("#kalender .filter-bar");
    let activeAgendaMonth = "Semua";

    function renderHomeAgendaFilters() {
      if (!agendaFilterBar) return;
      const monthLabels = [];
      data.getAgendaSorted().forEach(function (item) {
        const lbl = ui.getMonthYearFilterLabel(item.tanggal_agenda);
        if (lbl && monthLabels.indexOf(lbl) === -1) {
          monthLabels.push(lbl);
        }
      });

      agendaFilterBar.innerHTML = "";
      ["Semua"].concat(monthLabels).forEach(function (label) {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "chip" + (activeAgendaMonth === label ? " is-active" : "");
        btn.setAttribute("data-agenda-filter", label);
        btn.textContent = label;
        btn.addEventListener("click", function () {
          activeAgendaMonth = label;
          renderHomeAgendaFilters();
          renderHomeAgenda(activeAgendaMonth);
        });
        agendaFilterBar.appendChild(btn);
      });
    }

    renderHomeAgendaFilters();
    renderHomeAgenda("Semua");

    // 4. Homepage Faculty Template Quick Directory
    function renderHomeFacultyTabs() {
      const container = document.getElementById("faculty-tabs");
      if (!container) return;
      container.innerHTML = "";

      const list = data.INFORMASI_RUANGAN || [];
      list.forEach(function (fac) {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "faculty-tab" + (fac.id_info === activeFacultyId ? " is-active" : "");
        btn.setAttribute("role", "tab");
        btn.setAttribute("aria-selected", String(fac.id_info === activeFacultyId));

        const strong = document.createElement("strong");
        strong.textContent = fac.kode_fakultas + " — " + fac.nama_fakultas;

        const small = document.createElement("small");
        small.textContent = "Diperbarui: " + (fac.tgl_diperbarui_display || fac.tgl_diperbarui);

        btn.append(strong, small);
        btn.addEventListener("click", function () {
          activeFacultyId = fac.id_info;
          renderHomeFacultyTabs();
          renderHomeFacultyDetail();
        });

        container.appendChild(btn);
      });
    }

    function renderHomeFacultyDetail() {
      const detail = document.getElementById("faculty-detail");
      if (!detail) return;
      const list = data.INFORMASI_RUANGAN || [];
      if (list.length === 0) {
        detail.innerHTML = "";
        const p = document.createElement("p");
        p.textContent = "Belum ada template surat ruangan yang diterbitkan.";
        detail.appendChild(p);
        return;
      }

      const fac = list.find(function (f) {
        return f.id_info === activeFacultyId;
      }) || list[0];
      activeFacultyId = fac.id_info;

      detail.innerHTML = "";

      const head = document.createElement("div");
      head.className = "faculty-detail__head";

      const titleWrap = document.createElement("div");
      const badge = document.createElement("span");
      badge.className = "badge badge--navy";
      badge.textContent = "Ketentuan Fakultas (" + fac.kode_fakultas + ")";
      const h3 = document.createElement("h3");
      h3.textContent = fac.nama_fakultas;
      titleWrap.append(badge, h3);

      const updated = document.createElement("span");
      updated.className = "badge badge--demo";
      updated.textContent = fac.tgl_diperbarui_display || fac.tgl_diperbarui;

      head.append(titleWrap, updated);

      const rulesHeading = document.createElement("h4");
      rulesHeading.className = "faculty-rules-heading";
      rulesHeading.textContent = "Ketentuan Umum Peminjaman Ruangan";

      const rulesList = document.createElement("ol");
      rulesList.className = "faculty-rules";
      (fac.ketentuan_umum || []).forEach(function (rule) {
        const li = document.createElement("li");
        li.textContent = rule;
        rulesList.appendChild(li);
      });

      const disclaimer = document.createElement("p");
      disclaimer.className = "faculty-disclaimer";
      disclaimer.textContent =
        "Catatan: Berkas di bawah ini merupakan format rujukan awal (DOCX & PDF) dan belum disahkan secara resmi oleh fakultas.";

      const actions = document.createElement("div");
      actions.className = "faculty-actions";

      if (fac.file_template_surat) {
        const dlDocx = document.createElement("button");
        dlDocx.type = "button";
        dlDocx.className = "btn btn--navy btn--sm";
        dlDocx.textContent = "Unduh DOCX";
        dlDocx.addEventListener("click", function () {
          ui.triggerFileDownload(
            fac.file_template_surat,
            fac.file_nama_asli_docx || "template-ruangan-" + fac.kode_fakultas.toLowerCase() + ".docx"
          );
        });
        actions.appendChild(dlDocx);
      }

      if (fac.file_template_pdf) {
        const dlPdf = document.createElement("button");
        dlPdf.type = "button";
        dlPdf.className = "btn btn--gold btn--sm";
        dlPdf.textContent = "Unduh PDF";
        dlPdf.addEventListener("click", function () {
          ui.triggerFileDownload(
            fac.file_template_pdf,
            fac.file_nama_asli_pdf || "template-ruangan-" + fac.kode_fakultas.toLowerCase() + ".pdf"
          );
        });
        actions.appendChild(dlPdf);
      }

      const previewBtn = document.createElement("button");
      previewBtn.type = "button";
      previewBtn.className = "btn btn--ghost-dark btn--sm";
      previewBtn.textContent = "Lihat Format Surat";
      previewBtn.addEventListener("click", function () {
        ui.openDetailModal(
          "Format Surat · " + fac.kode_fakultas,
          fac.judul_template,
          fac.ringkasan_isi_surat || "Ringkasan isi surat tidak tersedia.",
          true
        );
      });

      actions.appendChild(previewBtn);
      detail.append(head, rulesHeading, rulesList, disclaimer, actions);
    }

    renderHomeFacultyTabs();
    renderHomeFacultyDetail();
  }

  document.addEventListener("DOMContentLoaded", initHomePage);
})(window);
