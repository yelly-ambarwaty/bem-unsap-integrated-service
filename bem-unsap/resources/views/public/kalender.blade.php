@extends('layouts.public')

@section('title', 'Kalender Program Kerja — BEM UNSAP')
@section('page_key', 'kalender')

@section('content')
    <section class="page-banner">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ url('/') }}">Beranda</a></li>
                    <li aria-current="page">Kalender Program Kerja</li>
                </ol>
            </nav>
            <div class="page-banner__head">
                <div>
                    <span class="eyebrow">Agenda Organisasi</span>
                    <h1>Kalender Program Kerja BEM UNSAP</h1>
                    <p>
                        Pantau jadwal kegiatan dan agenda program kerja BEM UNSAP setiap bulan. Kalender ini khusus untuk agenda kegiatan BEM, bukan kalender ketersediaan atau pemesanan ruangan.
                    </p>
                </div>
                <span class="badge badge--gold">Agenda Resmi</span>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div
                class="calendar-layout"
                x-data="bemAgendaCalendar(@js($calendarEvents))"
            >
                <div class="calendar-card">
                    <div class="calendar-toolbar">
                        <h2 x-text="monthLabel"></h2>
                        <div class="calendar-toolbar__btns">
                            <button type="button" class="btn btn--ghost-dark btn--sm" @click="prevMonth()">
                                &larr; Sebelumnya
                            </button>
                            <button type="button" class="btn btn--navy btn--sm" @click="goToday()">
                                Hari Ini
                            </button>
                            <button type="button" class="btn btn--ghost-dark btn--sm" @click="nextMonth()">
                                Berikutnya &rarr;
                            </button>
                        </div>
                    </div>

                    <div class="calendar-weekdays" aria-hidden="true">
                        <span>Sen</span>
                        <span>Sel</span>
                        <span>Rab</span>
                        <span>Kam</span>
                        <span>Jum</span>
                        <span>Sab</span>
                        <span>Min</span>
                    </div>

                    <div class="calendar-grid" role="region" aria-label="Kalender bulanan program kerja">
                        <template x-for="blank in leadingEmpty" :key="'b-' + blank">
                            <div class="cal-cell cal-cell--empty" aria-hidden="true"></div>
                        </template>
                        <template x-for="cell in monthCells" :key="cell.iso">
                            <button
                                type="button"
                                class="cal-cell"
                                :class="{
                                    'has-event': cell.events.length > 0,
                                    'is-today': cell.iso === todayIso,
                                    'is-selected': cell.iso === selectedIso
                                }"
                                :aria-pressed="(cell.iso === selectedIso).toString()"
                                @click="selectedIso = cell.iso"
                            >
                                <span class="cal-cell__num" x-text="cell.day"></span>
                                <span x-show="cell.events.length > 0" class="cal-cell__dot" aria-hidden="true"></span>
                            </button>
                        </template>
                    </div>

                    <div class="calendar-legend" aria-label="Keterangan warna kalender">
                        <span><i class="legend-dot legend-dot--today" aria-hidden="true"></i> Hari ini</span>
                        <span><i class="legend-dot legend-dot--event" aria-hidden="true"></i> Tanggal memiliki agenda</span>
                        <span><i class="legend-dot legend-dot--selected" aria-hidden="true"></i> Tanggal dipilih</span>
                    </div>
                </div>

                <aside class="selected-date-panel" aria-live="polite">
                    <div class="selected-date-panel__head">
                        <span class="badge badge--navy">Tanggal Dipilih</span>
                        <h2 x-text="selectedDateLabel"></h2>
                    </div>

                    <template x-if="selectedEvents.length === 0">
                        <div class="empty-state empty-state--compact">
                            <p>Tidak ada agenda program kerja BEM yang dijadwalkan pada tanggal ini.</p>
                        </div>
                    </template>

                    <div class="selected-events-stack" x-show="selectedEvents.length > 0">
                        <template x-for="ev in selectedEvents" :key="ev.id">
                            <article class="selected-event-card">
                                <h3 x-text="ev.judul"></h3>
                                <p style="white-space: pre-line;" x-text="ev.isi_konten"></p>
                            </article>
                        </template>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="section section--surface" aria-labelledby="upcoming-title">
        <div class="container">
            <div class="section-head section-head--split">
                <div>
                    <span class="eyebrow eyebrow--dark">Daftar Terjadwal</span>
                    <h2 id="upcoming-title">Seluruh Agenda Program Kerja Terdaftar</h2>
                    <p>Daftar agenda kegiatan BEM UNSAP yang telah diterbitkan.</p>
                </div>
                <form method="GET" action="{{ route('public.kalender') }}" class="filter-bar">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari agenda..."
                        style="padding: 0.5rem 0.75rem; border: 1px solid var(--border-200); border-radius: var(--radius-sm); background: #fff;"
                    />
                    <button type="submit" class="btn btn--navy btn--sm">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('public.kalender') }}" class="btn btn--ghost-dark btn--sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($agendas->isNotEmpty())
                <div class="agenda-list">
                    @foreach ($agendas as $agenda)
                        <article class="agenda-item">
                            <div class="agenda-date">
                                <strong>{{ $agenda->tanggal_agenda?->format('d') ?? '--' }}</strong>
                                <span>{{ $agenda->tanggal_agenda?->format('M Y') ?? '-' }}</span>
                            </div>
                            <div class="agenda-body">
                                <h3>{{ $agenda->judul }}</h3>
                                <p style="white-space: pre-line;">{{ $agenda->isi_konten }}</p>
                            </div>
                            @if ($agenda->lampiran_media)
                                <img
                                    src="{{ route('public.media.show', $agenda) }}"
                                    alt="{{ $agenda->judul }}"
                                    style="width: 140px; height: 96px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-200);"
                                />
                            @endif
                        </article>
                    @endforeach
                </div>

                <div style="margin-top: 1.5rem;">
                    {{ $agendas->links() }}
                </div>
            @else
                @include('partials.empty-state', ['title' => 'Belum Ada Agenda Program Kerja', 'message' => 'Tidak ada agenda program kerja terbit yang sesuai pencarian.'])
            @endif
        </div>
    </section>

    <script>
        function bemAgendaCalendar(events) {
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            const toIso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
            const todayIso = toIso(now.getFullYear(), now.getMonth(), now.getDate());
            const firstEventDate = Array.isArray(events) && events.length > 0 ? events[0].date : null;

            return {
                events: Array.isArray(events) ? events : [],
                todayIso,
                viewYear: now.getFullYear(),
                viewMonth: now.getMonth(),
                selectedIso: firstEventDate || todayIso,
                get monthLabel() {
                    return `${months[this.viewMonth]} ${this.viewYear}`;
                },
                get leadingEmpty() {
                    const raw = new Date(this.viewYear, this.viewMonth, 1).getDay();
                    return (raw + 6) % 7;
                },
                get monthCells() {
                    const totalDays = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
                    const cells = [];
                    for (let d = 1; d <= totalDays; d++) {
                        const iso = toIso(this.viewYear, this.viewMonth, d);
                        cells.push({
                            day: d,
                            iso,
                            events: this.events.filter((e) => e.date === iso),
                        });
                    }
                    return cells;
                },
                get selectedEvents() {
                    return this.events.filter((e) => e.date === this.selectedIso);
                },
                get selectedDateLabel() {
                    const parts = String(this.selectedIso).split('-');
                    if (parts.length !== 3) return this.selectedIso;
                    const monthName = months[parseInt(parts[1], 10) - 1] || parts[1];
                    return `${parseInt(parts[2], 10)} ${monthName} ${parts[0]}`;
                },
                prevMonth() {
                    if (this.viewMonth === 0) {
                        this.viewMonth = 11;
                        this.viewYear--;
                    } else {
                        this.viewMonth--;
                    }
                },
                nextMonth() {
                    if (this.viewMonth === 11) {
                        this.viewMonth = 0;
                        this.viewYear++;
                    } else {
                        this.viewMonth++;
                    }
                },
                goToday() {
                    const t = new Date();
                    this.viewYear = t.getFullYear();
                    this.viewMonth = t.getMonth();
                    this.selectedIso = this.todayIso;
                },
            };
        }
    </script>
@endsection
