(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initRiwayatPage() {
    const layout = BEM_PORTAL.ORMAWA_LAYOUT;
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!layout || !service) return;

    const user = layout.init("riwayat");
    if (!user) return;

    const searchInput = document.getElementById("hist-search");
    const catSelect = document.getElementById("hist-category");
    const statusSelect = document.getElementById("hist-status");
    const periodSelect = document.getElementById("hist-period");
    const sortSelect = document.getElementById("hist-sort");
    const resetBtn = document.getElementById("hist-reset-btn");
    const emptyResetBtn = document.getElementById("hist-empty-reset-btn");
    const countEl = document.getElementById("hist-count");
    const tbody = document.getElementById("hist-table-body");
    const mobileList = document.getElementById("hist-mobile-list");
    const emptyBox = document.getElementById("hist-empty");

    // Populate period options dynamically if new submissions are in newer months
    function syncPeriodOptions(allLetters) {
      if (!periodSelect) return;
      const existingValues = Array.from(periodSelect.options).map(function (o) {
        return o.value;
      });
      allLetters.forEach(function (l) {
        const ym = (l.tgl_pengajuan || "").slice(0, 7);
        if (ym && existingValues.indexOf(ym) === -1) {
          existingValues.push(ym);
          const opt = document.createElement("option");
          opt.value = ym;
          opt.textContent = ym;
          periodSelect.appendChild(opt);
        }
      });
    }

    function createActionElements(letter) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const detailBtn = document.createElement("a");
      detailBtn.href = "detail-surat.html?id=" + encodeURIComponent(letter.id_surat);
      detailBtn.className = "btn btn--ghost-dark btn--sm";
      detailBtn.textContent = "Lihat Detail";
      wrap.appendChild(detailBtn);

      if (letter.status_terkini === "Perlu Revisi") {
        const revBtn = document.createElement("a");
        revBtn.href = "revisi-surat.html?id=" + encodeURIComponent(letter.id_surat);
        revBtn.className = "btn btn--navy btn--sm";
        revBtn.textContent = "Unggah Revisi";
        wrap.appendChild(revBtn);
      } else if (letter.status_terkini === "Disetujui") {
        const approved = service.getApprovedDocument(letter.id_surat, user.id_user);
        if (approved) {
          const dlBtn = document.createElement("button");
          dlBtn.type = "button";
          dlBtn.className = "btn btn--gold btn--sm";
          dlBtn.textContent = "Unduh Tervalidasi";
          dlBtn.addEventListener("click", function () {
            if (BEM_PORTAL.UI && typeof BEM_PORTAL.UI.triggerFileDownload === "function") {
              BEM_PORTAL.UI.triggerFileDownload(
                approved.file_path,
                "surat-tervalidasi-" + letter.id_surat + ".pdf"
              );
            }
          });
          wrap.appendChild(dlBtn);
        }
      }

      return wrap;
    }

    function renderHistory() {
      const allLetters = service.getLettersByUser(user.id_user);
      syncPeriodOptions(allLetters);

      const q = (searchInput ? searchInput.value : "").trim().toLowerCase();
      const cat = catSelect ? catSelect.value : "Semua";
      const st = statusSelect ? statusSelect.value : "Semua";
      const period = periodSelect ? periodSelect.value : "Semua";
      const sortDir = sortSelect ? sortSelect.value : "desc";

      const filtered = allLetters
        .filter(function (letter) {
          const matchQ =
            !q ||
            letter.nomor_surat.toLowerCase().includes(q) ||
            letter.perihal.toLowerCase().includes(q);
          const matchCat = cat === "Semua" || letter.jenis_surat === cat;
          const matchStatus = st === "Semua" || letter.status_terkini === st;
          const matchPeriod = period === "Semua" || (letter.tgl_pengajuan || "").slice(0, 7) === period;
          return matchQ && matchCat && matchStatus && matchPeriod;
        })
        .sort(function (a, b) {
          return sortDir === "asc"
            ? a.tgl_pengajuan.localeCompare(b.tgl_pengajuan) || a.id_surat - b.id_surat
            : b.tgl_pengajuan.localeCompare(a.tgl_pengajuan) || b.id_surat - a.id_surat;
        });

      if (countEl) {
        countEl.textContent = "Menampilkan " + filtered.length + " dari " + allLetters.length + " pengajuan milik organisasi Anda";
      }

      if (tbody) tbody.innerHTML = "";
      if (mobileList) mobileList.innerHTML = "";
      if (emptyBox) emptyBox.hidden = filtered.length > 0;

      filtered.forEach(function (letter) {
        if (tbody) {
          const tr = document.createElement("tr");

          const tdNo = document.createElement("td");
          const sNo = document.createElement("strong");
          sNo.textContent = letter.nomor_surat;
          tdNo.appendChild(sNo);

          const tdJenis = document.createElement("td");
          tdJenis.textContent = letter.jenis_surat;

          const tdPerihal = document.createElement("td");
          tdPerihal.textContent = letter.perihal;

          const tdTgl = document.createElement("td");
          tdTgl.textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);

          const tdVer = document.createElement("td");
          tdVer.textContent = "v" + (letter.current_version || 1);

          const tdStatus = document.createElement("td");
          const badge = document.createElement("span");
          badge.className = layout.getStatusClass(letter.status_terkini);
          badge.textContent = letter.status_terkini;
          tdStatus.appendChild(badge);

          const tdActions = document.createElement("td");
          tdActions.appendChild(createActionElements(letter));

          tr.append(tdNo, tdJenis, tdPerihal, tdTgl, tdVer, tdStatus, tdActions);
          tbody.appendChild(tr);
        }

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
          meta.textContent =
            letter.jenis_surat +
            " · Versi v" +
            (letter.current_version || 1) +
            " · " +
            service.formatDateTimeWIB(letter.tgl_pengajuan);

          card.append(top, h3, meta, createActionElements(letter));
          mobileList.appendChild(card);
        }
      });
    }

    function resetFilters() {
      if (searchInput) searchInput.value = "";
      if (catSelect) catSelect.value = "Semua";
      if (statusSelect) statusSelect.value = "Semua";
      if (periodSelect) periodSelect.value = "Semua";
      if (sortSelect) sortSelect.value = "desc";
      renderHistory();
    }

    if (searchInput) searchInput.addEventListener("input", renderHistory);
    if (catSelect) catSelect.addEventListener("change", renderHistory);
    if (statusSelect) statusSelect.addEventListener("change", renderHistory);
    if (periodSelect) periodSelect.addEventListener("change", renderHistory);
    if (sortSelect) sortSelect.addEventListener("change", renderHistory);
    if (resetBtn) resetBtn.addEventListener("click", resetFilters);
    if (emptyResetBtn) emptyResetBtn.addEventListener("click", resetFilters);

    renderHistory();
  }

  document.addEventListener("DOMContentLoaded", initRiwayatPage);
})(window);
