(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function showBanner(el, type, msg) {
    if (!el) return;
    el.hidden = false;
    el.className = "form-feedback form-feedback--" + type;
    el.textContent = msg;
  }

  function createPublishPill(isPublished) {
    const span = document.createElement("span");
    span.className = "state-pill " + (isPublished !== false ? "state-pill--active" : "state-pill--draft");
    span.textContent = isPublished !== false ? "Terbit" : "Draf";
    return span;
  }

  // =========================================================================
  // 1. Profil, Kabinet, Visi Misi, Struktur & Kontak (admin/profil-kabinet.html)
  // =========================================================================
  function initProfilKabinetPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const root = document.getElementById("profil-kabinet-root");
    if (!root) return;

    const adminUser = layout.init("profil-kabinet");
    if (!adminUser) return;

    // Tabs switching
    const tabBtns = document.querySelectorAll("[data-pk-tab]");
    const panels = {
      identitas: document.getElementById("pk-panel-identitas"),
      visimisi: document.getElementById("pk-panel-visimisi"),
      struktur: document.getElementById("pk-panel-struktur"),
      kontak: document.getElementById("pk-panel-kontak")
    };

    tabBtns.forEach(function (btn) {
      btn.addEventListener("click", function () {
        const target = btn.getAttribute("data-pk-tab");
        tabBtns.forEach(function (b) {
          const active = b.getAttribute("data-pk-tab") === target;
          b.classList.toggle("is-active", active);
          b.setAttribute("aria-selected", String(active));
        });
        Object.keys(panels).forEach(function (key) {
          if (panels[key]) panels[key].hidden = key !== target;
        });
      });
    });

    // 1A. Cabinet Identity
    const idForm = document.getElementById("form-cabinet-identity");
    const idOrg = document.getElementById("id-nama-org");
    const idKabinet = document.getElementById("id-nama-kabinet");
    const idPeriode = document.getElementById("id-periode");
    const idPengenalan = document.getElementById("id-pengenalan");
    const fbIdentity = document.getElementById("feedback-identity");

    function loadIdentity() {
      const ci = service.getCabinetIdentity();
      idOrg.value = ci.nama_organisasi || "";
      idKabinet.value = ci.nama_kabinet || "";
      idPeriode.value = ci.periode || "";
      idPengenalan.value = ci.pengenalan || "";
    }
    loadIdentity();

    idForm.addEventListener("submit", function (event) {
      event.preventDefault();
      if (!idOrg.value.trim() || !idKabinet.value.trim() || !idPeriode.value.trim() || !idPengenalan.value.trim()) {
        showBanner(fbIdentity, "error", "Seluruh kolom identitas kabinet wajib diisi.");
        return;
      }
      const res = service.updateCabinetIdentity({
        nama_organisasi: idOrg.value,
        nama_kabinet: idKabinet.value,
        periode: idPeriode.value,
        pengenalan: idPengenalan.value
      });
      if (!res.ok) {
        showBanner(fbIdentity, "error", res.message);
        return;
      }
      document.querySelectorAll("[data-cabinet-name]").forEach(function (el) {
        el.textContent = res.cabinet_identity.nama_kabinet;
      });
      showBanner(fbIdentity, "success", "Identitas kabinet disimpan dan langsung tampil di portal publik.");
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Identitas kabinet diperbarui.");
    });

    // 1B. Visi & Misi
    const vmForm = document.getElementById("form-visi-misi");
    const vmVisiHead = document.getElementById("vm-visi-headline");
    const vmVisiSub = document.getElementById("vm-visi-sub");
    const vmMisiLines = document.getElementById("vm-misi-lines");
    const vmPublished = document.getElementById("vm-published");
    const fbVisiMisi = document.getElementById("feedback-visimisi");

    function loadVisiMisi() {
      const list = service.getAllContent("visi_misi");
      const visi = list.find(function (p) { return p.id_profil === 10 || /visi/i.test(p.judul); });
      const misi = list.find(function (p) { return p.id_profil === 11 || /misi/i.test(p.judul); });

      if (visi) {
        vmVisiHead.value = visi.isi_konten || "";
        vmVisiSub.value = visi.ringkasan || "";
        vmPublished.checked = visi.is_published !== false;
      }
      if (misi) {
        const pts =
          Array.isArray(misi.misi_list) && misi.misi_list.length > 0
            ? misi.misi_list
            : String(misi.isi_konten || "")
                .split("\n")
                .map(function (line) { return line.replace(/^\d+\.\s*/, "").trim(); })
                .filter(Boolean);
        vmMisiLines.value = pts.join("\n");
      }
    }
    loadVisiMisi();

    vmForm.addEventListener("submit", function (event) {
      event.preventDefault();
      const visiText = vmVisiHead.value.trim();
      const misiArray = vmMisiLines.value
        .split("\n")
        .map(function (l) { return l.replace(/^\d+\.\s*/, "").trim(); })
        .filter(Boolean);

      if (!visiText || misiArray.length === 0) {
        showBanner(fbVisiMisi, "error", "Pernyataan Visi dan minimal satu baris Misi wajib diisi.");
        return;
      }

      const list = service.getAllContent("visi_misi");
      const existingVisi = list.find(function (p) { return p.id_profil === 10 || /visi/i.test(p.judul); });
      const existingMisi = list.find(function (p) { return p.id_profil === 11 || /misi/i.test(p.judul); });
      const pub = vmPublished.checked;

      if (existingVisi) {
        service.updateProfilContent(existingVisi.id_profil, {
          judul: existingVisi.judul || "Visi BEM UNSAP",
          isi_konten: visiText,
          ringkasan: vmVisiSub.value.trim(),
          is_published: pub
        });
      } else {
        service.createProfilContent({
          kategori_konten: "visi_misi",
          judul: "Visi BEM UNSAP",
          isi_konten: visiText,
          ringkasan: vmVisiSub.value.trim(),
          is_published: pub
        });
      }

      const numberedMisi = misiArray
        .map(function (pt, idx) { return idx + 1 + ". " + pt; })
        .join("\n");

      if (existingMisi) {
        service.updateProfilContent(existingMisi.id_profil, {
          judul: existingMisi.judul || "Misi BEM UNSAP",
          isi_konten: numberedMisi,
          misi_list: misiArray,
          is_published: pub
        });
      } else {
        service.createProfilContent({
          kategori_konten: "visi_misi",
          judul: "Misi BEM UNSAP",
          isi_konten: numberedMisi,
          misi_list: misiArray,
          is_published: pub
        });
      }

      showBanner(fbVisiMisi, "success", "Visi dan Misi diperbarui dan tersinkron ke halaman Beranda & Profil.");
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Visi & Misi BEM diperbarui.");
    });

    // 1C. Struktur Kabinet CRUD
    const strTbody = document.getElementById("struktur-table-body");
    const strMobile = document.getElementById("struktur-mobile-list");
    const strEmpty = document.getElementById("struktur-empty");
    const strModal = document.getElementById("struktur-modal");
    const strModalTitle = document.getElementById("struktur-modal-title");
    const strForm = document.getElementById("struktur-form");
    const strId = document.getElementById("str-id");
    const strJudul = document.getElementById("str-judul");
    const strKelompok = document.getElementById("str-kelompok");
    const strDivisi = document.getElementById("str-divisi");
    const strInisial = document.getElementById("str-inisial");
    const strUrutan = document.getElementById("str-urutan");
    const strDesc = document.getElementById("str-desc");
    const strPub = document.getElementById("str-published");
    const fbStruktur = document.getElementById("feedback-struktur");
    let lastStrTrigger = null;

    function openStrModal(itemOrNull) {
      lastStrTrigger = document.activeElement;
      fbStruktur.hidden = true;
      if (itemOrNull) {
        strModalTitle.textContent = "Sunting Jabatan / Bidang";
        strId.value = String(itemOrNull.id_profil);
        strJudul.value = itemOrNull.judul || "";
        strKelompok.value = itemOrNull.kelompok_struktur || "Kementerian";
        strDivisi.value = itemOrNull.divisi || "";
        strInisial.value = itemOrNull.inisial || "";
        strUrutan.value = String(itemOrNull.urutan || 1);
        strDesc.value = itemOrNull.isi_konten || "";
        strPub.checked = itemOrNull.is_published !== false;
      } else {
        strModalTitle.textContent = "Tambah Jabatan / Kementerian";
        strId.value = "";
        strJudul.value = "";
        strKelompok.value = "Kementerian";
        strDivisi.value = "";
        strInisial.value = "";
        strUrutan.value = String(service.getAllContent("struktur_kabinet").length + 1);
        strDesc.value = "";
        strPub.checked = true;
      }
      strModal.hidden = false;
      strJudul.focus();
    }

    function closeStrModal() {
      if (!strModal || strModal.hidden) return;
      strModal.hidden = true;
      if (lastStrTrigger && typeof lastStrTrigger.focus === "function") lastStrTrigger.focus();
    }

    strModal.querySelectorAll("[data-close-struktur-modal]").forEach(function (el) {
      el.addEventListener("click", closeStrModal);
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !strModal.hidden) closeStrModal();
    });
    document.getElementById("btn-add-struktur").addEventListener("click", function () {
      openStrModal(null);
    });

    function buildStrActions(item) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className = "btn btn--ghost-dark btn--sm";
      editBtn.textContent = "Ubah";
      editBtn.addEventListener("click", function () { openStrModal(item); });

      const nextPub = item.is_published === false;
      const pubBtn = document.createElement("button");
      pubBtn.type = "button";
      pubBtn.className = "btn btn--ghost-dark btn--sm";
      pubBtn.textContent = nextPub ? "Terbitkan" : "Sembunyikan";
      pubBtn.addEventListener("click", function () {
        service.setProfilPublishStatus(item.id_profil, nextPub);
        renderStruktur();
        if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(nextPub ? "Jabatan diterbitkan." : "Jabatan disembunyikan (Draf).");
      });

      const delBtn = document.createElement("button");
      delBtn.type = "button";
      delBtn.className = "btn btn--danger-outline btn--sm";
      delBtn.textContent = "Hapus";
      delBtn.addEventListener("click", function () {
        layout.confirmAction({
          badge: "Hapus Struktur",
          title: "Hapus " + item.judul + "?",
          message: "Entri struktur kabinet ini akan dihapus dari daftar portal publik.",
          confirmLabel: "Hapus Entri",
          tone: "danger",
          onConfirm: function () {
            service.deleteProfilContent(item.id_profil);
            renderStruktur();
            if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Entri struktur kabinet dihapus.");
          }
        });
      });

      wrap.append(editBtn, pubBtn, delBtn);
      return wrap;
    }

    function renderStruktur() {
      const rows = service.getAllContent("struktur_kabinet");
      strTbody.innerHTML = "";
      strMobile.innerHTML = "";

      if (rows.length === 0) {
        strEmpty.hidden = false;
        return;
      }
      strEmpty.hidden = true;

      rows.forEach(function (item) {
        const tr = document.createElement("tr");
        const tdOrd = document.createElement("td");
        tdOrd.textContent = String(item.urutan || item.id_profil);

        const tdTitle = document.createElement("td");
        const st = document.createElement("strong");
        st.textContent = item.judul;
        const desc = document.createElement("div");
        desc.style.fontSize = "0.78rem";
        desc.style.color = "var(--ink-500)";
        desc.textContent = item.isi_konten;
        tdTitle.append(st, desc);

        const tdGrp = document.createElement("td");
        tdGrp.textContent = item.kelompok_struktur || "Kementerian";

        const tdDiv = document.createElement("td");
        tdDiv.textContent = item.divisi || "-";

        const tdPub = document.createElement("td");
        tdPub.appendChild(createPublishPill(item.is_published));

        const tdAct = document.createElement("td");
        tdAct.appendChild(buildStrActions(item));

        tr.append(tdOrd, tdTitle, tdGrp, tdDiv, tdPub, tdAct);
        strTbody.appendChild(tr);

        const card = document.createElement("article");
        card.className = "letter-mobile-card";
        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const badge = document.createElement("strong");
        badge.textContent = item.kelompok_struktur || "Kementerian";
        top.append(badge, createPublishPill(item.is_published));

        const h3 = document.createElement("h3");
        h3.textContent = item.judul;
        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent = (item.divisi || "-") + " · " + item.isi_konten;
        card.append(top, h3, meta, buildStrActions(item));
        strMobile.appendChild(card);
      });
    }

    strForm.addEventListener("submit", function (event) {
      event.preventDefault();
      if (!strJudul.value.trim() || !strDivisi.value.trim() || !strDesc.value.trim()) {
        showBanner(fbStruktur, "error", "Nama jabatan, bidang, dan deskripsi wajib diisi.");
        return;
      }
      const payload = {
        kategori_konten: "struktur_kabinet",
        judul: strJudul.value.trim(),
        kelompok_struktur: strKelompok.value,
        divisi: strDivisi.value.trim(),
        inisial: (strInisial.value.trim() || "BM").toUpperCase(),
        urutan: parseInt(strUrutan.value, 10) || 1,
        isi_konten: strDesc.value.trim(),
        is_published: strPub.checked
      };
      const editId = strId.value ? parseInt(strId.value, 10) : null;
      const res = editId ? service.updateProfilContent(editId, payload) : service.createProfilContent(payload);
      if (!res.ok) {
        showBanner(fbStruktur, "error", res.message);
        return;
      }
      closeStrModal();
      renderStruktur();
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(editId ? "Struktur kabinet diperbarui." : "Jabatan baru ditambahkan.");
    });

    renderStruktur();

    // 1D. Kontak Resmi
    const ktForm = document.getElementById("form-kontak-bem");
    const ktJudul = document.getElementById("kt-judul");
    const ktAlamat = document.getElementById("kt-alamat");
    const ktEmail = document.getElementById("kt-email");
    const ktJam = document.getElementById("kt-jam");
    const ktCatatan = document.getElementById("kt-catatan");
    const fbKontak = document.getElementById("feedback-kontak");

    function loadKontak() {
      const kontakList = service.getAllContent("kontak");
      const k = kontakList[0];
      if (!k) return;
      ktJudul.value = k.judul || "";
      ktAlamat.value = k.alamat || "";
      ktEmail.value = k.email_demo || "";
      ktJam.value = k.jam_layanan || "";
      ktCatatan.value = k.isi_konten || "";
    }
    loadKontak();

    ktForm.addEventListener("submit", function (event) {
      event.preventDefault();
      if (!ktJudul.value.trim() || !ktAlamat.value.trim() || !ktEmail.value.trim() || !ktJam.value.trim() || !ktCatatan.value.trim()) {
        showBanner(fbKontak, "error", "Seluruh kolom kontak sekretariat wajib diisi.");
        return;
      }
      const existing = service.getAllContent("kontak")[0];
      const payload = {
        kategori_konten: "kontak",
        judul: ktJudul.value.trim(),
        alamat: ktAlamat.value.trim(),
        email_demo: ktEmail.value.trim(),
        jam_layanan: ktJam.value.trim(),
        isi_konten: ktCatatan.value.trim(),
        is_published: true
      };
      const res = existing
        ? service.updateProfilContent(existing.id_profil, payload)
        : service.createProfilContent(payload);

      if (!res.ok) {
        showBanner(fbKontak, "error", res.message);
        return;
      }
      showBanner(fbKontak, "success", "Informasi kontak sekretariat berhasil disimpan.");
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Kontak sekretariat diperbarui.");
    });
  }

  // =========================================================================
  // 2. Berita Kegiatan CRUD (admin/berita.html)
  // =========================================================================
  function initBeritaAdminPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const tbody = document.getElementById("berita-table-body");
    if (!tbody) return;

    const adminUser = layout.init("berita");
    if (!adminUser) return;

    const searchInput = document.getElementById("brt-search");
    const catSelect = document.getElementById("brt-category");
    const pubSelect = document.getElementById("brt-pub-filter");
    const resetBtn = document.getElementById("brt-reset-filter");
    const countEl = document.getElementById("brt-count");
    const mobileList = document.getElementById("berita-mobile-list");
    const emptyEl = document.getElementById("berita-empty");

    const modal = document.getElementById("berita-modal");
    const modalTitle = document.getElementById("berita-modal-title");
    const form = document.getElementById("berita-form");
    const idInput = document.getElementById("brt-id");
    const judulInput = document.getElementById("brt-judul");
    const kategoriInput = document.getElementById("brt-kategori");
    const tglInput = document.getElementById("brt-tgl");
    const penulisInput = document.getElementById("brt-penulis");
    const unggulanInput = document.getElementById("brt-unggulan");
    const publishedInput = document.getElementById("brt-published");
    const ringkasanInput = document.getElementById("brt-ringkasan");
    const isiInput = document.getElementById("brt-isi");
    const fbBerita = document.getElementById("feedback-berita");
    let lastTrigger = null;

    function openBeritaModal(itemOrNull) {
      lastTrigger = document.activeElement;
      fbBerita.hidden = true;
      if (itemOrNull) {
        modalTitle.textContent = "Sunting Berita / Pengumuman";
        idInput.value = String(itemOrNull.id_profil);
        judulInput.value = itemOrNull.judul || "";
        kategoriInput.value = itemOrNull.kategori_berita || "Pengumuman";
        tglInput.value = itemOrNull.tgl_publikasi || service.nowJakartaIso().slice(0, 10);
        penulisInput.value = itemOrNull.penulis || "Sekretariat BEM UNSAP";
        unggulanInput.checked = Boolean(itemOrNull.unggulan);
        publishedInput.checked = itemOrNull.is_published !== false;
        ringkasanInput.value = itemOrNull.ringkasan || "";
        isiInput.value = itemOrNull.isi_konten || "";
      } else {
        modalTitle.textContent = "Tambah Berita / Pengumuman";
        idInput.value = "";
        judulInput.value = "";
        kategoriInput.value = "Pengumuman";
        tglInput.value = service.nowJakartaIso().slice(0, 10);
        penulisInput.value = adminUser.nama_lengkap || "Sekretariat BEM UNSAP";
        unggulanInput.checked = false;
        publishedInput.checked = true;
        ringkasanInput.value = "";
        isiInput.value = "";
      }
      modal.hidden = false;
      judulInput.focus();
    }

    function closeBeritaModal() {
      if (!modal || modal.hidden) return;
      modal.hidden = true;
      if (lastTrigger && typeof lastTrigger.focus === "function") lastTrigger.focus();
    }

    modal.querySelectorAll("[data-close-berita-modal]").forEach(function (el) {
      el.addEventListener("click", closeBeritaModal);
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) closeBeritaModal();
    });
    document.getElementById("btn-add-berita").addEventListener("click", function () {
      openBeritaModal(null);
    });

    function createRowActions(item) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className = "btn btn--ghost-dark btn--sm";
      editBtn.textContent = "Sunting";
      editBtn.addEventListener("click", function () { openBeritaModal(item); });

      const nextPub = item.is_published === false;
      const pubBtn = document.createElement("button");
      pubBtn.type = "button";
      pubBtn.className = "btn btn--ghost-dark btn--sm";
      pubBtn.textContent = nextPub ? "Terbitkan" : "Tarik (Draf)";
      pubBtn.addEventListener("click", function () {
        service.setProfilPublishStatus(item.id_profil, nextPub);
        renderBerita();
        if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(nextPub ? "Berita diterbitkan ke portal publik." : "Berita dijadikan draf.");
      });

      const delBtn = document.createElement("button");
      delBtn.type = "button";
      delBtn.className = "btn btn--danger-outline btn--sm";
      delBtn.textContent = "Hapus";
      delBtn.addEventListener("click", function () {
        layout.confirmAction({
          badge: "Hapus Berita",
          title: "Hapus Artikel Berita?",
          message: "Artikel '" + item.judul + "' akan dihapus permanen dari daftar berita.",
          confirmLabel: "Hapus Berita",
          tone: "danger",
          onConfirm: function () {
            service.deleteProfilContent(item.id_profil);
            renderBerita();
            if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Artikel berita dihapus.");
          }
        });
      });

      wrap.append(editBtn, pubBtn, delBtn);
      return wrap;
    }

    function renderBerita() {
      const all = service.getAllContent("berita").sort(function (a, b) {
        return String(b.tgl_publikasi || "").localeCompare(String(a.tgl_publikasi || "")) || b.id_profil - a.id_profil;
      });
      const q = searchInput.value.trim().toLowerCase();
      const cat = catSelect.value;
      const pubFilter = pubSelect.value;

      const filtered = all.filter(function (item) {
        if (cat !== "Semua" && item.kategori_berita !== cat) return false;
        const isPub = item.is_published !== false;
        if (pubFilter === "Terbit" && !isPub) return false;
        if (pubFilter === "Draf" && isPub) return false;
        if (q) {
          const hay = (item.judul + " " + (item.ringkasan || "") + " " + (item.penulis || "")).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });

      countEl.textContent = "Menampilkan " + filtered.length + " dari " + all.length + " artikel berita";
      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (filtered.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      filtered.forEach(function (item) {
        const tr = document.createElement("tr");

        const tdTitle = document.createElement("td");
        const st = document.createElement("strong");
        st.textContent = item.judul + (item.unggulan ? " ★" : "");
        const sub = document.createElement("div");
        sub.style.fontSize = "0.78rem";
        sub.style.color = "var(--ink-500)";
        sub.textContent = (item.penulis || "-") + " · " + (item.ringkasan || "");
        tdTitle.append(st, sub);

        const tdCat = document.createElement("td");
        tdCat.textContent = item.kategori_berita || "-";

        const tdDate = document.createElement("td");
        tdDate.textContent = item.tgl_publikasi_display || item.tgl_publikasi || "-";

        const tdPub = document.createElement("td");
        tdPub.appendChild(createPublishPill(item.is_published));

        const tdAct = document.createElement("td");
        tdAct.appendChild(createRowActions(item));

        tr.append(tdTitle, tdCat, tdDate, tdPub, tdAct);
        tbody.appendChild(tr);

        const card = document.createElement("article");
        card.className = "letter-mobile-card";
        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const catSpan = document.createElement("strong");
        catSpan.textContent = item.kategori_berita || "Berita";
        top.append(catSpan, createPublishPill(item.is_published));
        const h3 = document.createElement("h3");
        h3.textContent = item.judul;
        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent = (item.tgl_publikasi_display || item.tgl_publikasi || "-") + " · " + (item.penulis || "-");
        card.append(top, h3, meta, createRowActions(item));
        mobileList.appendChild(card);
      });
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      if (!judulInput.value.trim() || !tglInput.value || !penulisInput.value.trim() || !ringkasanInput.value.trim() || !isiInput.value.trim()) {
        showBanner(fbBerita, "error", "Seluruh kolom berita bertanda * wajib diisi.");
        return;
      }
      const payload = {
        kategori_konten: "berita",
        judul: judulInput.value.trim(),
        kategori_berita: kategoriInput.value,
        tgl_publikasi: tglInput.value,
        penulis: penulisInput.value.trim(),
        unggulan: unggulanInput.checked,
        is_published: publishedInput.checked,
        ringkasan: ringkasanInput.value.trim(),
        isi_konten: isiInput.value.trim(),
        lampiran_media: "assets/hero-campus-placeholder.svg"
      };
      const editId = idInput.value ? parseInt(idInput.value, 10) : null;
      const res = editId ? service.updateProfilContent(editId, payload) : service.createProfilContent(payload);
      if (!res.ok) {
        showBanner(fbBerita, "error", res.message);
        return;
      }
      closeBeritaModal();
      renderBerita();
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(editId ? "Artikel berita diperbarui." : "Berita baru ditambahkan.");
    });

    searchInput.addEventListener("input", renderBerita);
    catSelect.addEventListener("change", renderBerita);
    pubSelect.addEventListener("change", renderBerita);
    resetBtn.addEventListener("click", function () {
      searchInput.value = "";
      catSelect.value = "Semua";
      pubSelect.value = "Semua";
      renderBerita();
    });

    renderBerita();
  }

  // =========================================================================
  // 3. Kalender Program Kerja CRUD (admin/kalender-proker.html)
  // =========================================================================
  function initKalenderAdminPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const tbody = document.getElementById("agenda-table-body");
    if (!tbody) return;

    const adminUser = layout.init("kalender-proker");
    if (!adminUser) return;

    const searchInput = document.getElementById("agd-search");
    const pubFilter = document.getElementById("agd-pub-filter");
    const resetBtn = document.getElementById("agd-reset-filter");
    const countEl = document.getElementById("agd-count");
    const mobileList = document.getElementById("agenda-mobile-list");
    const emptyEl = document.getElementById("agenda-empty");

    const modal = document.getElementById("agenda-modal");
    const modalTitle = document.getElementById("agenda-modal-title");
    const form = document.getElementById("agenda-form");
    const idInput = document.getElementById("agd-id");
    const judulInput = document.getElementById("agd-judul");
    const tglInput = document.getElementById("agd-tanggal");
    const waktuInput = document.getElementById("agd-waktu");
    const lokasiInput = document.getElementById("agd-lokasi");
    const penyelenggaraInput = document.getElementById("agd-penyelenggara");
    const deskripsiInput = document.getElementById("agd-deskripsi");
    const publishedInput = document.getElementById("agd-published");
    const fbAgenda = document.getElementById("feedback-agenda");
    let lastTrigger = null;

    function openAgendaModal(itemOrNull) {
      lastTrigger = document.activeElement;
      fbAgenda.hidden = true;
      if (itemOrNull) {
        modalTitle.textContent = "Sunting Agenda Program Kerja";
        idInput.value = String(itemOrNull.id_profil);
        judulInput.value = itemOrNull.judul || "";
        tglInput.value = itemOrNull.tanggal_agenda || service.nowJakartaIso().slice(0, 10);
        waktuInput.value = itemOrNull.waktu_pelaksanaan || "";
        lokasiInput.value = itemOrNull.lokasi || "";
        penyelenggaraInput.value = itemOrNull.penyelenggara || "";
        deskripsiInput.value = itemOrNull.isi_konten || "";
        publishedInput.checked = itemOrNull.is_published !== false;
      } else {
        modalTitle.textContent = "Tambah Agenda Program Kerja";
        idInput.value = "";
        judulInput.value = "";
        tglInput.value = service.nowJakartaIso().slice(0, 10);
        waktuInput.value = "09.00 – 12.00 WIB";
        lokasiInput.value = "";
        penyelenggaraInput.value = "Sekretariat BEM UNSAP";
        deskripsiInput.value = "";
        publishedInput.checked = true;
      }
      modal.hidden = false;
      judulInput.focus();
    }

    function closeAgendaModal() {
      if (!modal || modal.hidden) return;
      modal.hidden = true;
      if (lastTrigger && typeof lastTrigger.focus === "function") lastTrigger.focus();
    }

    modal.querySelectorAll("[data-close-agenda-modal]").forEach(function (el) {
      el.addEventListener("click", closeAgendaModal);
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) closeAgendaModal();
    });
    document.getElementById("btn-add-agenda").addEventListener("click", function () {
      openAgendaModal(null);
    });

    function buildRowActions(item) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className = "btn btn--ghost-dark btn--sm";
      editBtn.textContent = "Ubah";
      editBtn.addEventListener("click", function () { openAgendaModal(item); });

      const nextPub = item.is_published === false;
      const pubBtn = document.createElement("button");
      pubBtn.type = "button";
      pubBtn.className = "btn btn--ghost-dark btn--sm";
      pubBtn.textContent = nextPub ? "Terbitkan" : "Sembunyikan";
      pubBtn.addEventListener("click", function () {
        service.setProfilPublishStatus(item.id_profil, nextPub);
        renderAgenda();
        if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(nextPub ? "Agenda ditampilkan di kalender publik." : "Agenda disembunyikan (Draf).");
      });

      const delBtn = document.createElement("button");
      delBtn.type = "button";
      delBtn.className = "btn btn--danger-outline btn--sm";
      delBtn.textContent = "Hapus";
      delBtn.addEventListener("click", function () {
        layout.confirmAction({
          badge: "Hapus Agenda",
          title: "Hapus Jadwal Agenda?",
          message: "Agenda '" + item.judul + "' akan dihapus dari Kalender Program Kerja.",
          confirmLabel: "Hapus Agenda",
          tone: "danger",
          onConfirm: function () {
            service.deleteProfilContent(item.id_profil);
            renderAgenda();
            if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Agenda program kerja dihapus.");
          }
        });
      });

      wrap.append(editBtn, pubBtn, delBtn);
      return wrap;
    }

    function renderAgenda() {
      const all = service.getAllContent("agenda").sort(function (a, b) {
        return String(a.tanggal_agenda || "").localeCompare(String(b.tanggal_agenda || ""));
      });
      const q = searchInput.value.trim().toLowerCase();
      const pub = pubFilter.value;

      const filtered = all.filter(function (item) {
        const isPub = item.is_published !== false;
        if (pub === "Terbit" && !isPub) return false;
        if (pub === "Draf" && isPub) return false;
        if (q) {
          const hay = (item.judul + " " + (item.lokasi || "") + " " + (item.penyelenggara || "")).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });

      countEl.textContent = "Menampilkan " + filtered.length + " dari " + all.length + " agenda program kerja";
      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (filtered.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      filtered.forEach(function (item) {
        const dateLabel = BEM_PORTAL.UI ? BEM_PORTAL.UI.formatIndonesianDate(item.tanggal_agenda) : item.tanggal_agenda;

        const tr = document.createElement("tr");
        const tdTime = document.createElement("td");
        const dtStrong = document.createElement("strong");
        dtStrong.textContent = dateLabel;
        const wk = document.createElement("div");
        wk.style.fontSize = "0.78rem";
        wk.style.color = "var(--ink-500)";
        wk.textContent = item.waktu_pelaksanaan || "-";
        tdTime.append(dtStrong, wk);

        const tdTitle = document.createElement("td");
        const jt = document.createElement("div");
        jt.style.fontWeight = "600";
        jt.textContent = item.judul;
        const desc = document.createElement("small");
        desc.style.color = "var(--ink-500)";
        desc.textContent = item.isi_konten || "";
        tdTitle.append(jt, desc);

        const tdLoc = document.createElement("td");
        const loc = document.createElement("div");
        loc.textContent = item.lokasi || "-";
        const pen = document.createElement("small");
        pen.style.color = "var(--ink-500)";
        pen.textContent = item.penyelenggara || "-";
        tdLoc.append(loc, pen);

        const tdPub = document.createElement("td");
        tdPub.appendChild(createPublishPill(item.is_published));

        const tdAct = document.createElement("td");
        tdAct.appendChild(buildRowActions(item));

        tr.append(tdTime, tdTitle, tdLoc, tdPub, tdAct);
        tbody.appendChild(tr);

        const card = document.createElement("article");
        card.className = "letter-mobile-card";
        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const stDate = document.createElement("strong");
        stDate.textContent = dateLabel;
        top.append(stDate, createPublishPill(item.is_published));

        const h3 = document.createElement("h3");
        h3.textContent = item.judul;
        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent = (item.waktu_pelaksanaan || "-") + " · " + (item.lokasi || "-");
        card.append(top, h3, meta, buildRowActions(item));
        mobileList.appendChild(card);
      });
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      if (!judulInput.value.trim() || !tglInput.value || !waktuInput.value.trim() || !lokasiInput.value.trim() || !penyelenggaraInput.value.trim() || !deskripsiInput.value.trim()) {
        showBanner(fbAgenda, "error", "Seluruh kolom agenda bertanda * wajib diisi.");
        return;
      }
      const payload = {
        kategori_konten: "agenda",
        judul: judulInput.value.trim(),
        tanggal_agenda: tglInput.value,
        waktu_pelaksanaan: waktuInput.value.trim(),
        lokasi: lokasiInput.value.trim(),
        penyelenggara: penyelenggaraInput.value.trim(),
        isi_konten: deskripsiInput.value.trim(),
        is_published: publishedInput.checked
      };
      const editId = idInput.value ? parseInt(idInput.value, 10) : null;
      const res = editId ? service.updateProfilContent(editId, payload) : service.createProfilContent(payload);
      if (!res.ok) {
        showBanner(fbAgenda, "error", res.message);
        return;
      }
      closeAgendaModal();
      renderAgenda();
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(editId ? "Agenda diperbarui." : "Agenda program kerja ditambahkan.");
    });

    searchInput.addEventListener("input", renderAgenda);
    pubFilter.addEventListener("change", renderAgenda);
    resetBtn.addEventListener("click", function () {
      searchInput.value = "";
      pubFilter.value = "Semua";
      renderAgenda();
    });

    renderAgenda();
  }

  document.addEventListener("DOMContentLoaded", function () {
    initProfilKabinetPage();
    initBeritaAdminPage();
    initKalenderAdminPage();
  });
})(window);
