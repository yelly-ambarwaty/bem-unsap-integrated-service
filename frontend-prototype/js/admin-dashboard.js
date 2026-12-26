(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initAdminDashboard() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const adminUser = layout.init("dashboard");
    if (!adminUser) return;

    function renderAll() {
      const stats = service.getDashboardStatistics(null);
      const allLetters = service.getAllLetters();

      document.getElementById("admin-stat-total").textContent = stats.total;
      document.getElementById("admin-stat-terkirim").textContent = stats.terkirim;
      document.getElementById("admin-stat-peninjauan").textContent = stats.dalamPeninjauan;
      document.getElementById("admin-stat-revisi").textContent = stats.perluRevisi;
      document.getElementById("admin-stat-disetujui").textContent = stats.disetujui;
      document.getElementById("admin-stat-akun").textContent = stats.activeOrmawaAccounts;
      document.getElementById("admin-stat-template").textContent = stats.publishedTemplates;

      renderPendingQueue(allLetters);
      renderRecentLetters(allLetters.slice(0, 6));
      renderFollowupLetters(allLetters);
    }

    function renderPendingQueue(letters) {
      const listEl = document.getElementById("admin-pending-list");
      const emptyEl = document.getElementById("admin-pending-empty");
      const countEl = document.getElementById("admin-pending-count");
      if (!listEl || !emptyEl || !countEl) return;

      const queue = letters.filter(function (l) {
        return l.status_terkini === "Terkirim" || l.status_terkini === "Dalam Peninjauan";
      });

      countEl.textContent = queue.length + " surat";
      listEl.innerHTML = "";

      if (queue.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      queue.slice(0, 5).forEach(function (letter) {
        const card = document.createElement("article");
        card.className = "revision-item";
        if (letter.status_terkini === "Dalam Peninjauan") {
          card.style.background = "var(--info-bg)";
          card.style.borderColor = "rgba(18, 68, 140, 0.3)";
        }

        const headerRow = document.createElement("div");
        headerRow.style.display = "flex";
        headerRow.style.justifyContent = "space-between";
        headerRow.style.alignItems = "center";
        headerRow.style.gap = "0.45rem";
        headerRow.style.flexWrap = "wrap";

        const strong = document.createElement("strong");
        strong.textContent = letter.nomor_surat + " · " + letter.asal_organisasi;

        headerRow.append(strong, service.createStatusBadge(letter.status_terkini));

        const p = document.createElement("p");
        p.textContent = letter.perihal + " (" + letter.jenis_surat + ")";

        const actions = document.createElement("div");
        actions.className = "revision-item__actions";

        if (letter.status_terkini === "Terkirim") {
          const startBtn = document.createElement("button");
          startBtn.type = "button";
          startBtn.className = "btn btn--navy btn--sm";
          startBtn.textContent = "Mulai Peninjauan";
          startBtn.addEventListener("click", function () {
            layout.confirmAction({
              badge: "Transisi Peninjauan",
              title: "Mulai Peninjauan Surat?",
              message:
                "Status surat " +
                letter.nomor_surat +
                " (" +
                letter.asal_organisasi +
                ") akan diubah dari Terkirim menjadi Dalam Peninjauan.",
              confirmLabel: "Mulai & Buka Detail",
              onConfirm: function () {
                const res = service.startReview(letter.id_surat, letter.current_version);
                if (!res.ok) {
                  if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(res.message);
                  return;
                }
                global.location.href = "detail-surat.html?id=" + letter.id_surat;
              }
            });
          });
          actions.appendChild(startBtn);
        }

        const openLink = document.createElement("a");
        openLink.href = "detail-surat.html?id=" + letter.id_surat;
        openLink.className = letter.status_terkini === "Dalam Peninjauan" ? "btn btn--navy btn--sm" : "btn btn--ghost-dark btn--sm";
        openLink.textContent = letter.status_terkini === "Dalam Peninjauan" ? "Lanjutkan Pemeriksaan" : "Buka Detail";
        actions.appendChild(openLink);

        card.append(headerRow, p, actions);
        listEl.appendChild(card);
      });
    }

    function renderRecentLetters(letters) {
      const tbody = document.getElementById("admin-recent-table-body");
      const mobileList = document.getElementById("admin-recent-mobile-list");
      const emptyEl = document.getElementById("admin-recent-empty");
      if (!tbody || !mobileList || !emptyEl) return;

      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (letters.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      letters.forEach(function (letter) {
        // Desktop row
        const tr = document.createElement("tr");

        const tdNum = document.createElement("td");
        const numStrong = document.createElement("strong");
        numStrong.textContent = letter.nomor_surat;
        const orgSub = document.createElement("div");
        orgSub.style.fontSize = "0.78rem";
        orgSub.style.color = "var(--ink-500)";
        orgSub.textContent = letter.asal_organisasi;
        tdNum.append(numStrong, orgSub);

        const tdSubject = document.createElement("td");
        const subTitle = document.createElement("div");
        subTitle.style.fontWeight = "600";
        subTitle.textContent = letter.perihal;
        const subCat = document.createElement("div");
        subCat.style.fontSize = "0.78rem";
        subCat.style.color = "var(--ink-500)";
        subCat.textContent = letter.jenis_surat + " (v" + (letter.current_version || 1) + ")";
        tdSubject.append(subTitle, subCat);

        const tdDate = document.createElement("td");
        tdDate.textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);

        const tdStatus = document.createElement("td");
        tdStatus.appendChild(service.createStatusBadge(letter.status_terkini));

        const tdAction = document.createElement("td");
        const actionWrap = document.createElement("div");
        actionWrap.className = "table-actions";

        const detailLink = document.createElement("a");
        detailLink.href = "detail-surat.html?id=" + letter.id_surat;
        detailLink.className = "btn btn--ghost-dark btn--sm";
        detailLink.textContent = letter.status_terkini === "Dalam Peninjauan" ? "Tinjau" : "Detail";
        actionWrap.appendChild(detailLink);

        tdAction.appendChild(actionWrap);
        tr.append(tdNum, tdSubject, tdDate, tdStatus, tdAction);
        tbody.appendChild(tr);

        // Mobile card
        const mCard = document.createElement("article");
        mCard.className = "letter-mobile-card";

        const mTop = document.createElement("div");
        mTop.className = "letter-mobile-card__top";
        const mOrg = document.createElement("strong");
        mOrg.textContent = letter.nomor_surat + " · " + letter.asal_organisasi;
        mTop.append(mOrg, service.createStatusBadge(letter.status_terkini));

        const mTitle = document.createElement("h3");
        mTitle.textContent = letter.perihal;

        const mMeta = document.createElement("div");
        mMeta.className = "letter-mobile-card__meta";
        mMeta.textContent = letter.jenis_surat + " · " + service.formatDateTimeWIB(letter.tgl_pengajuan);

        const mLink = document.createElement("a");
        mLink.href = "detail-surat.html?id=" + letter.id_surat;
        mLink.className = "btn btn--navy btn--sm";
        mLink.textContent = "Buka Detail";

        mCard.append(mTop, mTitle, mMeta, mLink);
        mobileList.appendChild(mCard);
      });
    }

    function renderFollowupLetters(letters) {
      const listEl = document.getElementById("admin-followup-list");
      const emptyEl = document.getElementById("admin-followup-empty");
      const countEl = document.getElementById("admin-followup-count");
      if (!listEl || !emptyEl || !countEl) return;

      const revisions = letters.filter(function (l) {
        return l.status_terkini === "Perlu Revisi";
      });

      countEl.textContent = revisions.length + " surat";
      listEl.innerHTML = "";

      if (revisions.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      revisions.slice(0, 4).forEach(function (letter) {
        const noteEntry = service.getLatestRevisionNote(letter.id_surat);
        const card = document.createElement("article");
        card.className = "revision-item";

        const title = document.createElement("strong");
        title.textContent = letter.nomor_surat + " · " + letter.asal_organisasi;

        const desc = document.createElement("p");
        desc.textContent = noteEntry && noteEntry.catatan_revisi ? noteEntry.catatan_revisi : letter.perihal;

        const actions = document.createElement("div");
        actions.className = "revision-item__actions";

        const detailBtn = document.createElement("a");
        detailBtn.href = "detail-surat.html?id=" + letter.id_surat;
        detailBtn.className = "btn btn--ghost-dark btn--sm";
        detailBtn.textContent = "Lihat Catatan & Histori";
        actions.appendChild(detailBtn);

        card.append(title, desc, actions);
        listEl.appendChild(card);
      });
    }

    renderAll();
  }

  document.addEventListener("DOMContentLoaded", initAdminDashboard);
})(window);
