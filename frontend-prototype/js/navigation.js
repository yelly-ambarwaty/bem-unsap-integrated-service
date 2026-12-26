(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});
  let lastFocusedEl = null;

  function getBasePath() {
    return document.body && document.body.dataset.basePath ? document.body.dataset.basePath : "";
  }

  function resolvePath(relativePath) {
    if (!relativePath) return "";
    return getBasePath() + relativePath;
  }

  function showToast(message) {
    const toast = document.getElementById("toast");
    if (!toast) return;
    toast.textContent = message;
    toast.hidden = false;
    global.clearTimeout(showToast._timer);
    showToast._timer = global.setTimeout(function () {
      toast.hidden = true;
    }, 3600);
  }

  function initActiveNav() {
    const currentPage = document.body ? document.body.dataset.page : "";
    if (!currentPage) return;

    document.querySelectorAll("[data-nav-key]").forEach(function (link) {
      const isCurrent = link.getAttribute("data-nav-key") === currentPage;
      link.classList.toggle("is-active", isCurrent);
      if (isCurrent) {
        link.setAttribute("aria-current", "page");
      } else {
        link.removeAttribute("aria-current");
      }
    });
  }

  function initMobileNav() {
    const toggle = document.getElementById("nav-toggle");
    const nav = document.getElementById("primary-nav");
    if (!toggle || !nav) return;

    function closeMenu() {
      toggle.setAttribute("aria-expanded", "false");
      nav.classList.remove("is-open");
    }

    toggle.addEventListener("click", function () {
      const expanded = toggle.getAttribute("aria-expanded") === "true";
      toggle.setAttribute("aria-expanded", String(!expanded));
      nav.classList.toggle("is-open", !expanded);
    });

    nav.querySelectorAll("a, button").forEach(function (item) {
      item.addEventListener("click", closeMenu);
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && nav.classList.contains("is-open")) {
        closeMenu();
        toggle.focus();
      }
    });
  }

  function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    lastFocusedEl = document.activeElement;
    modal.hidden = false;
    const focusTarget = modal.querySelector("input, button, [tabindex]");
    if (focusTarget) focusTarget.focus();
  }

  function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.hidden = true;
    if (lastFocusedEl && typeof lastFocusedEl.focus === "function") {
      lastFocusedEl.focus();
    }
  }

  function openDetailModal(badgeText, titleText, bodyText, isPreformatted) {
    const badgeEl = document.getElementById("detail-modal-badge");
    const titleEl = document.getElementById("detail-modal-title");
    const bodyEl = document.getElementById("detail-modal-body");
    if (!badgeEl || !titleEl || !bodyEl) return;

    badgeEl.textContent = badgeText;
    titleEl.textContent = titleText;
    bodyEl.innerHTML = "";

    if (isPreformatted) {
      const pre = document.createElement("pre");
      pre.textContent = bodyText;
      bodyEl.appendChild(pre);
    } else {
      String(bodyText || "")
        .split("\n\n")
        .forEach(function (para) {
          const p = document.createElement("p");
          p.textContent = para;
          bodyEl.appendChild(p);
        });
    }

    openModal("detail-modal");
  }

  function initModals() {
    document.querySelectorAll("[data-close-modal]").forEach(function (closer) {
      closer.addEventListener("click", function () {
        closeModal(closer.getAttribute("data-close-modal"));
      });
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        ["detail-modal", "login-modal"].forEach(function (id) {
          const modal = document.getElementById(id);
          if (modal && !modal.hidden) {
            closeModal(id);
          }
        });
      }
    });
  }

  function formatIndonesianDate(isoDate) {
    if (!isoDate) return "";
    const parts = isoDate.split("-");
    if (parts.length !== 3) return isoDate;
    const months = [
      "Januari",
      "Februari",
      "Maret",
      "April",
      "Mei",
      "Juni",
      "Juli",
      "Agustus",
      "September",
      "Oktober",
      "November",
      "Desember"
    ];
    const year = parts[0];
    const monthIndex = parseInt(parts[1], 10) - 1;
    const day = parseInt(parts[2], 10);
    return day + " " + (months[monthIndex] || parts[1]) + " " + year;
  }

  function getShortMonthLabel(isoDate) {
    if (!isoDate) return "";
    const parts = isoDate.split("-");
    if (parts.length !== 3) return "";
    const shortMonths = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    const monthIndex = parseInt(parts[1], 10) - 1;
    return shortMonths[monthIndex] || parts[1];
  }

  function getMonthYearFilterLabel(isoDate) {
    if (!isoDate) return "";
    const parts = isoDate.split("-");
    if (parts.length !== 3) return "";
    const months = [
      "Januari",
      "Februari",
      "Maret",
      "April",
      "Mei",
      "Juni",
      "Juli",
      "Agustus",
      "September",
      "Oktober",
      "November",
      "Desember"
    ];
    const monthIndex = parseInt(parts[1], 10) - 1;
    return (months[monthIndex] || parts[1]) + " " + parts[0];
  }

  function triggerFileDownload(fileRef, downloadFilename) {
    if (!fileRef) {
      showToast("Berkas tidak tersedia.");
      return;
    }
    const svc = BEM_PORTAL.SHARED_SERVICE || BEM_PORTAL.ORMAWA_SERVICE;
    if (String(fileRef).indexOf("local-idb://") === 0) {
      if (!svc || typeof svc.getLocalPdfBlobUrl !== "function") {
        showToast("Penyimpanan berkas lokal tidak tersedia.");
        return;
      }
      svc.getLocalPdfBlobUrl(fileRef).then(function (blobUrl) {
        if (!blobUrl) {
          showToast("Berkas lokal sementara tidak ditemukan di IndexedDB peramban.");
          return;
        }
        const tempLink = document.createElement("a");
        tempLink.href = blobUrl;
        tempLink.download = downloadFilename || "dokumen-surat.pdf";
        document.body.appendChild(tempLink);
        tempLink.click();
        tempLink.remove();
        global.setTimeout(function () {
          URL.revokeObjectURL(blobUrl);
        }, 1500);
      });
      return;
    }

    const tempLink = document.createElement("a");
    tempLink.href = resolvePath(fileRef);
    tempLink.download = downloadFilename || fileRef.split("/").pop();
    document.body.appendChild(tempLink);
    tempLink.click();
    tempLink.remove();
  }

  function mountNotificationBell() {
    const svc = BEM_PORTAL.SHARED_SERVICE || BEM_PORTAL.ORMAWA_SERVICE;
    const topbarRight = document.querySelector(".dash-topbar__right");
    if (!svc || !topbarRight || typeof svc.getNotificationsForCurrentUser !== "function") return;
    if (document.getElementById("notif-wrap")) return;

    const currentUser = svc.getCurrentDemoUser();
    if (!currentUser) return;

    const wrap = document.createElement("div");
    wrap.className = "notif-wrap";
    wrap.id = "notif-wrap";

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "notif-btn";
    btn.id = "notif-bell-btn";
    btn.setAttribute("aria-label", "Notifikasi E-Surat");
    btn.setAttribute("aria-haspopup", "true");
    btn.setAttribute("aria-expanded", "false");
    btn.setAttribute("aria-controls", "notif-dropdown");
    btn.innerHTML =
      '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>' +
      '<path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';

    const badge = document.createElement("span");
    badge.className = "notif-badge";
    badge.id = "notif-badge";
    badge.hidden = true;
    badge.textContent = "0";
    btn.appendChild(badge);

    const dropdown = document.createElement("div");
    dropdown.className = "notif-dropdown";
    dropdown.id = "notif-dropdown";
    dropdown.setAttribute("role", "region");
    dropdown.setAttribute("aria-label", "Daftar Notifikasi E-Surat");
    dropdown.hidden = true;

    const head = document.createElement("div");
    head.className = "notif-dropdown__head";
    const titleWrap = document.createElement("div");
    titleWrap.className = "notif-dropdown__title";
    const titleStrong = document.createElement("strong");
    titleStrong.textContent = "Notifikasi E-Surat";
    const subSmall = document.createElement("small");
    subSmall.id = "notif-subtitle";
    subSmall.textContent = "Memuat notifikasi...";
    titleWrap.append(titleStrong, subSmall);

    const markAllBtn = document.createElement("button");
    markAllBtn.type = "button";
    markAllBtn.className = "notif-mark-all-btn";
    markAllBtn.id = "notif-mark-all-btn";
    markAllBtn.textContent = "Tandai semua dibaca";

    head.append(titleWrap, markAllBtn);

    const listEl = document.createElement("div");
    listEl.className = "notif-list";
    listEl.id = "notif-list";

    const foot = document.createElement("div");
    foot.className = "notif-dropdown__foot";
    const syncSpan = document.createElement("span");
    syncSpan.id = "notif-sync-label";
    const moreBtn = document.createElement("button");
    moreBtn.type = "button";
    moreBtn.className = "notif-read-btn";
    moreBtn.id = "notif-load-more-btn";
    moreBtn.textContent = "Muat lebih banyak";
    moreBtn.hidden = true;
    foot.append(syncSpan, moreBtn);

    dropdown.append(head, listEl, foot);
    wrap.append(btn, dropdown);
    topbarRight.insertBefore(wrap, topbarRight.firstChild);

    let visibleLimit = 12;
    let currentEligibleIdsSnapshot = [];
    let pollTimer = null;

    function renderBellState() {
      const data = svc.getNotificationsForCurrentUser(visibleLimit);
      listEl.innerHTML = "";

      if (!data.ok) {
        badge.hidden = true;
        btn.setAttribute("aria-label", "Notifikasi E-Surat (akses tidak aktif)");
        subSmall.textContent = "Akses tidak aktif";
        markAllBtn.disabled = true;
        moreBtn.hidden = true;
        const errDiv = document.createElement("div");
        errDiv.className = "notif-error";
        errDiv.textContent = "Sesi akun tidak aktif atau tidak berwenang membaca notifikasi.";
        listEl.appendChild(errDiv);
        return;
      }

      currentEligibleIdsSnapshot = data.eligibleIds || [];
      if (data.unreadCount > 0) {
        badge.hidden = false;
        badge.textContent = data.unreadCount > 99 ? "99+" : String(data.unreadCount);
        btn.setAttribute("aria-label", "Notifikasi E-Surat (" + data.unreadCount + " belum dibaca)");
      } else {
        badge.hidden = true;
        badge.textContent = "0";
        btn.setAttribute("aria-label", "Notifikasi E-Surat (semua sudah dibaca)");
      }

      subSmall.textContent =
        data.unreadCount > 0
          ? data.unreadCount + " belum dibaca dari " + data.totalCount + " peristiwa"
          : data.totalCount + " riwayat peristiwa dibaca";
      markAllBtn.disabled = data.unreadCount === 0;
      moreBtn.hidden = !data.hasMore;
      syncSpan.textContent = "Pembaruan lokal: " + svc.formatDateTimeWIB(svc.nowJakartaIso());

      if (data.items.length === 0) {
        const emptyDiv = document.createElement("div");
        emptyDiv.className = "notif-empty";
        emptyDiv.textContent = "Belum ada pemberitahuan aktivitas E-Surat untuk akun ini.";
        listEl.appendChild(emptyDiv);
        return;
      }

      data.items.forEach(function (ev) {
        const item = document.createElement("article");
        item.className = "notif-item" + (ev.is_read ? "" : " is-unread");

        const top = document.createElement("div");
        top.className = "notif-item__top";
        const statusWrap = document.createElement("span");
        statusWrap.className = "notif-item__status";
        if (!ev.is_read) {
          const dot = document.createElement("span");
          dot.className = "notif-dot";
          dot.setAttribute("aria-hidden", "true");
          statusWrap.appendChild(dot);
        }
        const evTitle = document.createElement("span");
        evTitle.textContent = ev.event_title + (ev.is_read ? "" : " (Baru)");
        statusWrap.appendChild(evTitle);

        const timeSpan = document.createElement("span");
        timeSpan.textContent = svc.formatDateTimeWIB(ev.waktu_update);
        top.append(statusWrap, timeSpan);

        const openLink = document.createElement("button");
        openLink.type = "button";
        openLink.className = "notif-item__link";
        const subj = document.createElement("span");
        subj.className = "notif-item__subject";
        subj.textContent = ev.nomor_surat + " · " + ev.perihal;
        const desc = document.createElement("span");
        desc.className = "notif-item__desc";
        desc.textContent = ev.event_desc;
        openLink.append(subj, desc);

        openLink.addEventListener("click", function () {
          const res = svc.markNotificationRead(ev.id_tracking);
          if (!res.ok) {
            showToast(res.message || "Gagal membuka notifikasi.");
            renderBellState();
            return;
          }
          renderBellState();
          global.location.href = res.detailUrl;
        });

        const itemFoot = document.createElement("div");
        itemFoot.className = "notif-item__foot";
        const orgSpan = document.createElement("span");
        orgSpan.textContent = ev.org_label + " · " + ev.status_tahapan;
        itemFoot.appendChild(orgSpan);

        if (!ev.is_read) {
          const readBtn = document.createElement("button");
          readBtn.type = "button";
          readBtn.className = "notif-read-btn";
          readBtn.textContent = "Tandai dibaca";
          readBtn.addEventListener("click", function (event) {
            event.stopPropagation();
            const res = svc.markNotificationRead(ev.id_tracking);
            if (!res.ok) {
              showToast(res.message || "Gagal menandai notifikasi.");
              return;
            }
            renderBellState();
          });
          itemFoot.appendChild(readBtn);
        } else {
          const readMark = document.createElement("span");
          readMark.textContent = "Dibaca";
          itemFoot.appendChild(readMark);
        }

        item.append(top, openLink, itemFoot);
        listEl.appendChild(item);
      });
    }

    function openDropdown() {
      renderBellState();
      dropdown.hidden = false;
      btn.setAttribute("aria-expanded", "true");
    }

    function closeDropdown() {
      if (dropdown.hidden) return;
      dropdown.hidden = true;
      btn.setAttribute("aria-expanded", "false");
    }

    btn.addEventListener("click", function (event) {
      event.stopPropagation();
      if (dropdown.hidden) {
        openDropdown();
      } else {
        closeDropdown();
      }
    });

    markAllBtn.addEventListener("click", function (event) {
      event.stopPropagation();
      const res = svc.markAllNotificationsRead(currentEligibleIdsSnapshot);
      if (!res.ok) {
        showToast(res.message || "Gagal menandai semua notifikasi.");
        return;
      }
      renderBellState();
      showToast("Semua notifikasi saat ini ditandai telah dibaca.");
    });

    moreBtn.addEventListener("click", function (event) {
      event.stopPropagation();
      visibleLimit += 10;
      renderBellState();
    });

    document.addEventListener("click", function (event) {
      if (!wrap.contains(event.target)) {
        closeDropdown();
      }
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !dropdown.hidden) {
        closeDropdown();
        btn.focus();
      }
    });

    global.addEventListener("storage", function (event) {
      if (!event.key || event.key === svc.STATE_KEY_V3 || event.key === svc.SESSION_KEY) {
        renderBellState();
      }
    });
    global.addEventListener("focus", renderBellState);
    global.addEventListener("bem:state-updated", renderBellState);
    document.addEventListener("visibilitychange", function () {
      if (!document.hidden) renderBellState();
    });

    pollTimer = global.setInterval(function () {
      if (!document.hidden) renderBellState();
    }, 5000);

    global.addEventListener("beforeunload", function () {
      if (pollTimer) global.clearInterval(pollTimer);
    });

    renderBellState();
  }

  BEM_PORTAL.UI = {
    resolvePath: resolvePath,
    showToast: showToast,
    openModal: openModal,
    closeModal: closeModal,
    openDetailModal: openDetailModal,
    formatIndonesianDate: formatIndonesianDate,
    getShortMonthLabel: getShortMonthLabel,
    getMonthYearFilterLabel: getMonthYearFilterLabel,
    triggerFileDownload: triggerFileDownload,
    mountNotificationBell: mountNotificationBell
  };

  document.addEventListener("DOMContentLoaded", function () {
    initActiveNav();
    initMobileNav();
    initModals();
  });
})(window);
