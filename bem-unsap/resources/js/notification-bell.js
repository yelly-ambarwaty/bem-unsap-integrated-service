export default function notificationBell(config) {
    return {
        open: false,
        loading: false,
        sessionExpired: false,
        errorMessage: '',
        items: [],
        unreadCount: 0,
        snapshotMaxId: null,
        hasMore: false,
        perPage: 12,
        checkedAtLabel: '',
        pollTimer: null,
        isFetchingCount: false,
        isFetchingList: false,
        isMutating: false,
        mutationVersion: 0,
        lastUnreadSeq: 0,
        lastListSeq: 0,
        boundVisibilityHandler: null,
        boundFocusHandler: null,
        boundUnloadHandler: null,

        init() {
            this.fetchList(false);
            if (!document.hidden) {
                this.startPolling();
            }

            this.boundVisibilityHandler = () => this.onVisibilityChange();
            this.boundFocusHandler = () => this.onWindowFocus();
            this.boundUnloadHandler = () => this.stopPolling();

            document.addEventListener('visibilitychange', this.boundVisibilityHandler);
            window.addEventListener('focus', this.boundFocusHandler);
            window.addEventListener('beforeunload', this.boundUnloadHandler);
        },

        destroy() {
            this.stopPolling();
            if (this.boundVisibilityHandler) {
                document.removeEventListener('visibilitychange', this.boundVisibilityHandler);
            }
            if (this.boundFocusHandler) {
                window.removeEventListener('focus', this.boundFocusHandler);
            }
            if (this.boundUnloadHandler) {
                window.removeEventListener('beforeunload', this.boundUnloadHandler);
            }
        },

        startPolling() {
            this.stopPolling();
            if (this.sessionExpired || document.hidden) {
                return;
            }
            this.pollTimer = window.setInterval(() => {
                if (document.hidden || this.sessionExpired) {
                    return;
                }
                if (this.open) {
                    this.fetchList(true);
                } else {
                    this.fetchUnreadCount();
                }
            }, 5000);
        },

        stopPolling() {
            if (this.pollTimer !== null) {
                window.clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        onVisibilityChange() {
            if (document.hidden) {
                this.stopPolling();
                return;
            }
            if (!this.sessionExpired) {
                this.startPolling();
                if (this.open) {
                    this.fetchList(true);
                } else {
                    this.fetchUnreadCount();
                }
            }
        },

        onWindowFocus() {
            if (document.hidden || this.sessionExpired) {
                return;
            }
            if (this.open) {
                this.fetchList(true);
            } else {
                this.fetchUnreadCount();
            }
        },

        toggleDropdown() {
            this.open = !this.open;
            if (this.open && !this.sessionExpired) {
                this.fetchList(false);
            }
        },

        closeDropdown() {
            this.open = false;
        },

        getCsrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') || '' : config.csrfToken || '';
        },

        handleAuthFailure(response) {
            if (response.status === 401 || response.status === 403 || response.redirected) {
                this.sessionExpired = true;
                this.stopPolling();
                this.errorMessage = 'Sesi berakhir atau akun tidak berwenang. Silakan masuk ulang.';
                return true;
            }
            return false;
        },

        async fetchUnreadCount() {
            if (this.isFetchingCount || this.sessionExpired) {
                return;
            }

            this.isFetchingCount = true;
            const seq = ++this.lastUnreadSeq;
            const mutVer = this.mutationVersion;

            try {
                const res = await fetch(config.unreadUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (this.handleAuthFailure(res)) {
                    return;
                }
                if (!res.ok) {
                    return;
                }

                const data = await res.json();
                if (mutVer !== this.mutationVersion || seq < this.lastUnreadSeq) {
                    return;
                }

                if (data && data.ok) {
                    this.unreadCount = Number(data.unread_count || 0);
                    this.checkedAtLabel = data.checked_at_wib ? `Diperbarui ${data.checked_at_wib}` : '';
                    this.errorMessage = '';
                }
            } catch (_err) {
                // Keep quiet on background count polling; next 5s tick recovers without flooding.
            } finally {
                this.isFetchingCount = false;
            }
        },

        async fetchList(silent = false) {
            if (this.isFetchingList || this.sessionExpired) {
                return;
            }

            this.isFetchingList = true;
            if (!silent && this.items.length === 0) {
                this.loading = true;
            }
            const seq = ++this.lastListSeq;
            const mutVer = this.mutationVersion;

            try {
                const url = `${config.indexUrl}?per_page=${encodeURIComponent(this.perPage)}&page=1`;
                const res = await fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (this.handleAuthFailure(res)) {
                    return;
                }
                if (!res.ok) {
                    if (!silent) {
                        this.errorMessage = 'Gagal memuat daftar notifikasi.';
                    }
                    return;
                }

                const data = await res.json();
                if (mutVer !== this.mutationVersion || seq < this.lastListSeq) {
                    return;
                }

                if (data && data.ok) {
                    this.items = Array.isArray(data.items) ? data.items : [];
                    this.unreadCount = Number(data.unread_count || 0);
                    this.snapshotMaxId = data.snapshot_max_id ? Number(data.snapshot_max_id) : null;
                    this.hasMore = Boolean(data.pagination && data.pagination.has_more);
                    this.errorMessage = '';
                }
            } catch (_err) {
                if (!silent) {
                    this.errorMessage = 'Tidak dapat terhubung ke server notifikasi.';
                }
            } finally {
                this.loading = false;
                this.isFetchingList = false;
            }
        },

        async openNotification(item) {
            if (!item || this.isMutating || this.sessionExpired) {
                return;
            }

            this.isMutating = true;
            this.mutationVersion++;

            try {
                const readUrl = config.readUrlTemplate.replace('__ID__', encodeURIComponent(item.id_tracking));
                const res = await fetch(readUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.getCsrfToken(),
                    },
                    body: JSON.stringify({}),
                });

                if (this.handleAuthFailure(res)) {
                    return;
                }
                if (!res.ok) {
                    this.errorMessage = 'Gagal menandai notifikasi dibaca.';
                    return;
                }

                const data = await res.json();
                if (!item.is_read) {
                    item.is_read = true;
                }
                if (data && typeof data.unread_count === 'number') {
                    this.unreadCount = data.unread_count;
                }

                const targetUrl = (data && data.detail_url) || item.detail_url;
                if (targetUrl) {
                    window.location.assign(targetUrl);
                }
            } catch (_err) {
                this.errorMessage = 'Gagal membuka detail notifikasi.';
            } finally {
                this.isMutating = false;
            }
        },

        async markAllAsRead() {
            if (this.isMutating || this.sessionExpired || this.unreadCount === 0) {
                return;
            }

            this.isMutating = true;
            this.mutationVersion++;

            try {
                const payload = this.snapshotMaxId ? { max_id_tracking: this.snapshotMaxId } : {};
                const res = await fetch(config.readAllUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.getCsrfToken(),
                    },
                    body: JSON.stringify(payload),
                });

                if (this.handleAuthFailure(res)) {
                    return;
                }
                if (!res.ok) {
                    this.errorMessage = 'Gagal menandai semua notifikasi.';
                    return;
                }

                const data = await res.json();
                const upperBound = this.snapshotMaxId;
                this.items = this.items.map((it) => {
                    if (!upperBound || Number(it.id_tracking) <= upperBound) {
                        return { ...it, is_read: true };
                    }
                    return it;
                });
                if (data && typeof data.unread_count === 'number') {
                    this.unreadCount = data.unread_count;
                }
                this.errorMessage = '';
            } catch (_err) {
                this.errorMessage = 'Gagal mengirim permintaan tandai semua dibaca.';
            } finally {
                this.isMutating = false;
            }
        },

        loadMore() {
            if (this.perPage >= 50 || this.isFetchingList) {
                return;
            }
            this.perPage = Math.min(50, this.perPage + 12);
            this.fetchList(false);
        },
    };
}
