(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initOrmawaDashboard() {
    const layout = BEM_PORTAL.ORMAWA_LAYOUT;
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!layout || !service) return;

    const user = layout.init("dashboard");
    if (!user) return;

    // 1. Statistics from actual active organization records
    const stats = service.getDashboardStatistics(user.id_user);
    document.getElementById("stat-total").textContent = String(stats.total);
    document.getElementById("stat-terkirim").textContent = String(stats.terkirim);
    document.getElementById("stat-peninjauan").textContent = String(stats.dalamPeninjauan);
    document.getElementById("stat-revisi").textContent = String(stats.perluRevisi);
    document.getElementById("stat-disetujui").textContent = String(stats.disetujui);

    // 2. Recent Submissions (top 5)
    const letters = service.getLettersByUser(user.id_user);
    const recent = letters.slice(0, 5);
    const tbody = document.getElementById("recent-table-body");
    const mobileList = document.getElementById("recent-mobile-list");
    const emptyBox = document.getElementById("recent-empty");

    if (tbody) tbody.innerHTML = "";
    if (mobileList) mobileList.innerHTML = "";
    if (emptyBox) emptyBox.hidden = recent.length > 0;

    recent.forEach(function (letter) {
      // Table Row (Desktop)
      if (tbody) {
        const tr = document.createElement("tr");

        const tdNo = document.createElement("td");
        const strongNo = document.createElement("strong");
        strongNo.textContent = letter.nomor_surat;
        tdNo.appendChild(strongNo);

        const tdInfo = document.createElement("td");
        const spanJenis = document.createElement("span");
        spanJenis.className = "meta-label";
        spanJenis.textContent = letter.jenis_surat;
        const divPerihal = document.createElement("div");
        divPerihal.textContent = letter.perihal;
        tdInfo.append(spanJenis, divPerihal);

        const tdDate = document.createElement("td");
        tdDate.textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);

        const tdStatus = document.createElement("td");
        const badge = document.createElement("span");
        badge.className = layout.getStatusClass(letter.status_terkini);
        badge.textContent = letter.status_terkini;
        tdStatus.appendChild(badge);

        const tdAction = document.createElement("td");
        const detailLink = document.createElement("a");
        detailLink.href = "detail-surat.html?id=" + encodeURIComponent(letter.id_surat);
        detailLink.className = "btn btn--ghost-dark btn--sm";
        detailLink.textContent = "Detail";
        tdAction.appendChild(detailLink);

        tr.append(tdNo, tdInfo, tdDate, tdStatus, tdAction);
        tbody.appendChild(tr);
      }

      // Mobile Card
      if (mobileList) {
        const card = document.createElement("article");
        card.className = "letter-mobile-card";

        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const noEl = document.createElement("strong");
        noEl.textContent = letter.nomor_surat;
        const badge = document.createElement("span");
        badge.className = layout.getStatusClass(letter.status_terkini);
        badge.textContent = letter.status_terkini;
        top.append(noEl, badge);

        const h3 = document.createElement("h3");
        h3.textContent = letter.perihal;

        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent = letter.jenis_surat + " · " + service.formatDateTimeWIB(letter.tgl_pengajuan);

        const link = document.createElement("a");
        link.href = "detail-surat.html?id=" + encodeURIComponent(letter.id_surat);
        link.className = "btn btn--navy btn--sm";
        link.textContent = "Lihat Detail & Tracking";

        card.append(top, h3, meta, link);
        mobileList.appendChild(card);
      }
    });

    // 3. Revision Attention Panel
    const needsRevision = letters.filter(function (l) {
      return l.status_terkini === "Perlu Revisi";
    });
    const revList = document.getElementById("revision-attention-list");
    const revEmpty = document.getElementById("revision-empty");
    const revCount = document.getElementById("revision-badge-count");

    if (revCount) {
      revCount.textContent = needsRevision.length + " surat";
    }
    if (revEmpty) {
      revEmpty.hidden = needsRevision.length > 0;
    }
    if (revList) {
      revList.innerHTML = "";
      needsRevision.forEach(function (letter) {
        const latestNote = service.getLatestRevisionNote(letter.id_surat);
        const box = document.createElement("article");
        box.className = "revision-item";

        const title = document.createElement("strong");
        title.textContent = letter.nomor_surat + " — " + letter.perihal;

        const note = document.createElement("p");
        note.textContent = latestNote
          ? "Catatan Admin: " + latestNote.catatan_revisi
          : "Memerlukan unggah ulang dokumen perbaikan.";

        const actions = document.createElement("div");
        actions.className = "revision-item__actions";

        const revBtn = document.createElement("a");
        revBtn.href = "revisi-surat.html?id=" + encodeURIComponent(letter.id_surat);
        revBtn.className = "btn btn--navy btn--sm";
        revBtn.textContent = "Unggah Revisi";

        const detailBtn = document.createElement("a");
        detailBtn.href = "detail-surat.html?id=" + encodeURIComponent(letter.id_surat);
        detailBtn.className = "btn btn--ghost-dark btn--sm";
        detailBtn.textContent = "Detail";

        actions.append(revBtn, detailBtn);
        box.append(title, note, actions);
        revList.appendChild(box);
      });
    }
  }

  document.addEventListener("DOMContentLoaded", initOrmawaDashboard);
})(window);
