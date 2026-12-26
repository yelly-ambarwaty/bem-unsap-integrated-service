(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  const MONTH_NAMES_ID = [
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

  function toIsoDate(year, monthIndex, day) {
    const m = String(monthIndex + 1).padStart(2, "0");
    const d = String(day).padStart(2, "0");
    return year + "-" + m + "-" + d;
  }

  function initCalendarPage() {
    const grid = document.getElementById("calendar-grid");
    if (!grid || !BEM_PORTAL.DATA || !BEM_PORTAL.UI) return;

    const monthLabel = document.getElementById("cal-month-label");
    const prevBtn = document.getElementById("cal-prev");
    const nextBtn = document.getElementById("cal-next");
    const todayBtn = document.getElementById("cal-today");
    const selectedPanel = document.getElementById("selected-date-panel");
    const upcomingList = document.getElementById("upcoming-agenda-list");

    const allAgenda = BEM_PORTAL.DATA.getAgendaSorted();
    const today = new Date();
    const todayIso = toIsoDate(today.getFullYear(), today.getMonth(), today.getDate());

    // Start on current month (Dec 2026) and select today if it has events or current date
    let viewYear = today.getFullYear();
    let viewMonth = today.getMonth();
    let selectedIso = todayIso;

    function getEventsForDate(isoDate) {
      return allAgenda.filter(function (item) {
        return item.tanggal_agenda === isoDate;
      });
    }

    function openAgendaModal(item) {
      BEM_PORTAL.UI.openDetailModal(
        "Agenda Program Kerja · " + BEM_PORTAL.UI.formatIndonesianDate(item.tanggal_agenda),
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
    }

    function renderSelectedDatePanel() {
      if (!selectedPanel) return;
      selectedPanel.innerHTML = "";

      const header = document.createElement("div");
      header.className = "selected-date-panel__head";
      const label = document.createElement("span");
      label.className = "badge badge--navy";
      label.textContent = "Tanggal Dipilih";
      const dateHeading = document.createElement("h2");
      dateHeading.textContent = BEM_PORTAL.UI.formatIndonesianDate(selectedIso);
      header.append(label, dateHeading);
      selectedPanel.appendChild(header);

      const events = getEventsForDate(selectedIso);
      if (events.length === 0) {
        const empty = document.createElement("div");
        empty.className = "empty-state empty-state--compact";
        const p = document.createElement("p");
        p.textContent = "Tidak ada agenda program kerja BEM yang dijadwalkan pada tanggal ini.";
        empty.appendChild(p);
        selectedPanel.appendChild(empty);
        return;
      }

      const stack = document.createElement("div");
      stack.className = "selected-events-stack";
      events.forEach(function (ev) {
        const card = document.createElement("article");
        card.className = "selected-event-card";

        const h3 = document.createElement("h3");
        h3.textContent = ev.judul;

        const desc = document.createElement("p");
        desc.textContent = ev.isi_konten;

        const meta = document.createElement("div");
        meta.className = "agenda-meta";
        meta.textContent = ev.waktu_pelaksanaan + "  •  " + ev.lokasi + "  •  " + ev.penyelenggara;

        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn--navy btn--sm";
        btn.textContent = "Lihat Detail Agenda";
        btn.addEventListener("click", function () {
          openAgendaModal(ev);
        });

        card.append(h3, desc, meta, btn);
        stack.appendChild(card);
      });
      selectedPanel.appendChild(stack);
    }

    function renderCalendarGrid() {
      if (monthLabel) {
        monthLabel.textContent = MONTH_NAMES_ID[viewMonth] + " " + viewYear;
      }

      grid.innerHTML = "";

      // Monday = 0 ... Sunday = 6
      const firstDayRaw = new Date(viewYear, viewMonth, 1).getDay();
      const leadingEmpty = (firstDayRaw + 6) % 7;
      const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

      for (let i = 0; i < leadingEmpty; i++) {
        const blank = document.createElement("div");
        blank.className = "cal-cell cal-cell--empty";
        blank.setAttribute("aria-hidden", "true");
        grid.appendChild(blank);
      }

      for (let day = 1; day <= daysInMonth; day++) {
        const iso = toIsoDate(viewYear, viewMonth, day);
        const events = getEventsForDate(iso);
        const isToday = iso === todayIso;
        const isSelected = iso === selectedIso;

        const cellBtn = document.createElement("button");
        cellBtn.type = "button";
        cellBtn.className = "cal-cell";
        if (events.length > 0) cellBtn.classList.add("has-event");
        if (isToday) cellBtn.classList.add("is-today");
        if (isSelected) cellBtn.classList.add("is-selected");

        cellBtn.setAttribute(
          "aria-label",
          BEM_PORTAL.UI.formatIndonesianDate(iso) +
            (events.length > 0 ? ", " + events.length + " agenda" : ", tidak ada agenda")
        );
        cellBtn.setAttribute("aria-pressed", String(isSelected));

        const num = document.createElement("span");
        num.className = "cal-cell__num";
        num.textContent = String(day);
        cellBtn.appendChild(num);

        if (events.length > 0) {
          const indicator = document.createElement("span");
          indicator.className = "cal-cell__badge";
          indicator.textContent = events.length + " agenda";
          cellBtn.appendChild(indicator);
        }

        cellBtn.addEventListener("click", function () {
          selectedIso = iso;
          renderCalendarGrid();
          renderSelectedDatePanel();
        });

        grid.appendChild(cellBtn);
      }
    }

    function renderUpcomingList() {
      if (!upcomingList) return;
      upcomingList.innerHTML = "";

      allAgenda.forEach(function (item) {
        const row = document.createElement("article");
        row.className = "agenda-item";

        const dateBox = document.createElement("div");
        dateBox.className = "agenda-date";
        const dayEl = document.createElement("strong");
        dayEl.textContent = (item.tanggal_agenda || "").split("-")[2] || "--";
        const monthEl = document.createElement("span");
        monthEl.textContent = BEM_PORTAL.UI.getShortMonthLabel(item.tanggal_agenda);
        dateBox.append(dayEl, monthEl);

        const body = document.createElement("div");
        body.className = "agenda-body";
        const title = document.createElement("h3");
        title.textContent = item.judul;
        const desc = document.createElement("p");
        desc.textContent = item.isi_konten;
        const meta = document.createElement("div");
        meta.className = "agenda-meta";
        meta.textContent =
          BEM_PORTAL.UI.formatIndonesianDate(item.tanggal_agenda) +
          "  •  " +
          item.waktu_pelaksanaan +
          "  •  " +
          item.lokasi;
        body.append(title, desc, meta);

        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "btn btn--navy btn--sm";
        btn.textContent = "Detail Agenda";
        btn.addEventListener("click", function () {
          openAgendaModal(item);
        });

        row.append(dateBox, body, btn);
        upcomingList.appendChild(row);
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener("click", function () {
        viewMonth -= 1;
        if (viewMonth < 0) {
          viewMonth = 11;
          viewYear -= 1;
        }
        renderCalendarGrid();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener("click", function () {
        viewMonth += 1;
        if (viewMonth > 11) {
          viewMonth = 0;
          viewYear += 1;
        }
        renderCalendarGrid();
      });
    }

    if (todayBtn) {
      todayBtn.addEventListener("click", function () {
        viewYear = today.getFullYear();
        viewMonth = today.getMonth();
        selectedIso = todayIso;
        renderCalendarGrid();
        renderSelectedDatePanel();
      });
    }

    renderCalendarGrid();
    renderSelectedDatePanel();
    renderUpcomingList();
  }

  document.addEventListener("DOMContentLoaded", initCalendarPage);
})(window);
