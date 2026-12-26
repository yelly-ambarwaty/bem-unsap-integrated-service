<div
    class="notif-wrap"
    x-data="notificationBell({
        indexUrl: @js(route('notifications.index')),
        unreadUrl: @js(route('notifications.unread-count')),
        readAllUrl: @js(route('notifications.read-all')),
        readUrlTemplate: @js(route('notifications.read', ['tracking' => '__ID__'])),
        csrfToken: @js(csrf_token())
    })"
    @keydown.escape.window="closeDropdown()"
    @click.outside="closeDropdown()"
>
    <button
        type="button"
        class="notif-btn"
        @click="toggleDropdown()"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
        :aria-label="unreadCount > 0 ? 'Notifikasi E-Surat (' + unreadCount + ' belum dibaca)' : 'Notifikasi E-Surat'"
    >
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
        </svg>
        <span
            x-show="unreadCount > 0"
            x-text="unreadCount > 99 ? '99+' : unreadCount"
            x-cloak
            class="notif-badge"
        ></span>
    </button>

    <div
        x-show="open"
        x-cloak
        role="region"
        aria-label="Daftar Notifikasi E-Surat"
        class="notif-dropdown"
    >
        <div class="notif-dropdown__head">
            <div class="notif-dropdown__title">
                <strong>Notifikasi E-Surat</strong>
                <small x-text="unreadCount > 0 ? unreadCount + ' belum dibaca' : 'Semua terbaca'"></small>
            </div>
            <button
                type="button"
                class="notif-mark-all-btn"
                @click="markAllAsRead()"
                :disabled="unreadCount === 0 || isMutating || sessionExpired"
            >
                Tandai semua dibaca
            </button>
        </div>

        <template x-if="errorMessage">
            <div role="alert" class="notif-error" x-text="errorMessage"></div>
        </template>

        <div class="notif-list">
            <template x-if="loading && items.length === 0">
                <div class="notif-empty">Memuat notifikasi...</div>
            </template>

            <template x-if="!loading && items.length === 0 && !errorMessage">
                <div class="notif-empty">Belum ada notifikasi aktivitas E-Surat.</div>
            </template>

            <template x-for="item in items" :key="item.id_tracking">
                <div class="notif-item" :class="{ 'is-unread': !item.is_read }">
                    <div class="notif-item__top">
                        <span class="notif-item__status">
                            <span x-show="!item.is_read" class="notif-dot" aria-hidden="true"></span>
                            <span x-text="item.title"></span>
                        </span>
                        <span x-text="item.waktu_update"></span>
                    </div>

                    <button
                        type="button"
                        class="notif-item__link"
                        @click="openNotification(item)"
                    >
                        <span class="notif-item__subject" x-text="item.nomor_surat + ' — ' + item.perihal"></span>
                        <span class="notif-item__desc" x-text="item.message"></span>
                    </button>

                    <div class="notif-item__foot">
                        <span x-text="item.organisasi ? (item.organisasi + ' · ' + item.status_tahapan) : item.status_tahapan"></span>
                        <button
                            type="button"
                            class="notif-read-btn"
                            x-show="!item.is_read"
                            @click="openNotification(item)"
                        >
                            Lihat
                        </button>
                        <span x-show="item.is_read">Dibaca</span>
                    </div>
                </div>
            </template>
        </div>

        <div class="notif-dropdown__foot">
            <span x-text="checkedAtLabel || 'Polling aktif 5 detik'"></span>
            <button
                type="button"
                class="notif-mark-all-btn"
                x-show="hasMore && perPage < 50"
                @click="loadMore()"
            >
                Muat lebih banyak
            </button>
        </div>
    </div>
</div>
