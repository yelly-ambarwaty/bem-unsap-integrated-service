(function () {
    'use strict';

    let lastFocusedEl = null;
    let pendingConfirmForm = null;

    function initMobileNav() {
        const toggle = document.getElementById('nav-toggle');
        const nav = document.getElementById('primary-nav');
        if (!toggle || !nav) {
            return;
        }

        const closeMenu = () => {
            toggle.setAttribute('aria-expanded', 'false');
            nav.classList.remove('is-open');
        };

        toggle.addEventListener('click', () => {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            nav.classList.toggle('is-open', !expanded);
        });

        nav.querySelectorAll('a, button').forEach((item) => {
            item.addEventListener('click', closeMenu);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                closeMenu();
                toggle.focus();
            }
        });
    }

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) {
            return;
        }
        lastFocusedEl = document.activeElement;
        modal.hidden = false;
        const focusTarget = modal.querySelector('input:not([type="hidden"]), button, [tabindex]');
        if (focusTarget) {
            focusTarget.focus();
        }
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal || modal.hidden) {
            return;
        }
        modal.hidden = true;
        if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
            lastFocusedEl.focus();
        }
    }

    function initModals() {
        document.querySelectorAll('[data-open-login]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const mode = trigger.getAttribute('data-open-login') || 'portal';
                const ctxEl = document.getElementById('login-context');
                if (ctxEl) {
                    ctxEl.textContent =
                        mode === 'esurat'
                            ? 'Masuk sebagai Pengurus Ormawa untuk mengajukan atau memantau E-Surat organisasi Anda.'
                            : 'Khusus Pengurus Ormawa dan Admin BEM. Mahasiswa/Publik dapat mengakses informasi tanpa login.';
                }
                openModal('login-modal');
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach((closer) => {
            closer.addEventListener('click', () => {
                closeModal(closer.getAttribute('data-close-modal'));
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }
            ['login-modal', 'confirm-modal'].forEach((id) => {
                const modal = document.getElementById(id);
                if (modal && !modal.hidden) {
                    closeModal(id);
                    if (id === 'confirm-modal') {
                        pendingConfirmForm = null;
                    }
                }
            });
        });
    }

    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            btn.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', String(show));
                btn.textContent = show ? 'Sembunyi' : 'Lihat';
            });
        });
    }

    function initDashboardSidebar() {
        const shell = document.getElementById('dash-shell');
        const menuBtn = document.getElementById('dash-menu-btn');
        const backdrop = document.getElementById('dash-backdrop');
        if (!shell || !menuBtn) {
            return;
        }

        const closeMobileDrawer = () => {
            shell.classList.remove('is-mobile-open');
            menuBtn.setAttribute('aria-expanded', 'false');
        };

        menuBtn.addEventListener('click', () => {
            if (window.innerWidth <= 1024) {
                const open = shell.classList.toggle('is-mobile-open');
                menuBtn.setAttribute('aria-expanded', String(open));
            } else {
                const collapsed = shell.classList.toggle('is-sidebar-collapsed');
                menuBtn.setAttribute('aria-expanded', String(!collapsed));
            }
        });

        if (backdrop) {
            backdrop.addEventListener('click', closeMobileDrawer);
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && shell.classList.contains('is-mobile-open')) {
                closeMobileDrawer();
                menuBtn.focus();
            }
        });
    }

    function initConfirmForms() {
        const modal = document.getElementById('confirm-modal');
        const okBtn = document.getElementById('confirm-modal-ok');
        const badgeEl = document.getElementById('confirm-modal-badge');
        const titleEl = document.getElementById('confirm-modal-title');
        const msgEl = document.getElementById('confirm-modal-message');

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-message')) {
                return;
            }
            if (form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            const message = form.getAttribute('data-confirm-message') || 'Lanjutkan tindakan ini?';

            if (!modal || !okBtn) {
                if (window.confirm(message)) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
                return;
            }

            pendingConfirmForm = form;
            if (badgeEl) {
                badgeEl.textContent = form.getAttribute('data-confirm-badge') || 'Konfirmasi Tindakan';
            }
            if (titleEl) {
                titleEl.textContent = form.getAttribute('data-confirm-title') || 'Lanjutkan Aksi Ini?';
            }
            if (msgEl) {
                msgEl.textContent = message;
            }

            const tone = form.getAttribute('data-confirm-tone') || 'navy';
            okBtn.textContent = form.getAttribute('data-confirm-label') || 'Ya, Lanjutkan';
            okBtn.className =
                tone === 'danger'
                    ? 'btn btn--danger btn--sm'
                    : tone === 'gold'
                      ? 'btn btn--gold btn--sm'
                      : 'btn btn--navy btn--sm';

            openModal('confirm-modal');
        });

        if (okBtn) {
            okBtn.addEventListener('click', () => {
                const targetForm = pendingConfirmForm;
                pendingConfirmForm = null;
                closeModal('confirm-modal');
                if (targetForm) {
                    targetForm.dataset.confirmed = 'true';
                    targetForm.submit();
                }
            });
        }
    }

    function initPdfPickers() {
        document.querySelectorAll('[data-pdf-picker]').forEach((root) => {
            const input = root.querySelector('input[type="file"]');
            const dropzone = root.querySelector('[data-pdf-dropzone]');
            const pickBtn = root.querySelector('[data-pdf-pick]');
            const replaceBtn = root.querySelector('[data-pdf-replace]');
            const removeBtn = root.querySelector('[data-pdf-remove]');
            const selectedBox = root.querySelector('[data-pdf-selected]');
            const fileNameEl = root.querySelector('[data-pdf-filename]');
            const fileSizeEl = root.querySelector('[data-pdf-filesize]');
            const previewTargetId = root.getAttribute('data-pdf-preview-frame');
            const emptyTargetId = root.getAttribute('data-pdf-preview-empty');
            const wrapTargetId = root.getAttribute('data-pdf-preview-wrap');
            const previewFrame = previewTargetId ? document.getElementById(previewTargetId) : null;
            const previewEmpty = emptyTargetId ? document.getElementById(emptyTargetId) : null;
            const previewWrap = wrapTargetId ? document.getElementById(wrapTargetId) : null;

            if (!input) {
                return;
            }

            let activeBlobUrl = null;

            const revokePreview = () => {
                if (activeBlobUrl) {
                    URL.revokeObjectURL(activeBlobUrl);
                    activeBlobUrl = null;
                }
            };

            const formatBytes = (bytes) => {
                if (!bytes) return '0 B';
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            };

            const updateSelection = () => {
                revokePreview();
                const file = input.files && input.files[0] ? input.files[0] : null;
                if (!file) {
                    if (selectedBox) selectedBox.hidden = true;
                    if (previewWrap) previewWrap.hidden = true;
                    if (previewEmpty) previewEmpty.hidden = false;
                    if (previewFrame) previewFrame.removeAttribute('src');
                    return;
                }

                if (fileNameEl) fileNameEl.textContent = file.name;
                if (fileSizeEl) fileSizeEl.textContent = formatBytes(file.size);
                if (selectedBox) selectedBox.hidden = false;

                if (previewFrame && (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf'))) {
                    activeBlobUrl = URL.createObjectURL(file);
                    previewFrame.src = activeBlobUrl;
                    if (previewWrap) previewWrap.hidden = false;
                    if (previewEmpty) previewEmpty.hidden = true;
                }
            };

            if (pickBtn) {
                pickBtn.addEventListener('click', () => input.click());
            }
            if (replaceBtn) {
                replaceBtn.addEventListener('click', () => input.click());
            }
            if (removeBtn) {
                removeBtn.addEventListener('click', () => {
                    input.value = '';
                    updateSelection();
                });
            }

            if (dropzone) {
                dropzone.addEventListener('dragover', (event) => {
                    event.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
                dropzone.addEventListener('dragleave', () => {
                    dropzone.classList.remove('is-dragover');
                });
                dropzone.addEventListener('drop', (event) => {
                    event.preventDefault();
                    dropzone.classList.remove('is-dragover');
                    if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files.length > 0) {
                        const dt = new DataTransfer();
                        dt.items.add(event.dataTransfer.files[0]);
                        input.files = dt.files;
                        updateSelection();
                    }
                });
            }

            input.addEventListener('change', updateSelection);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMobileNav();
        initModals();
        initPasswordToggles();
        initDashboardSidebar();
        initConfirmForms();
        initPdfPickers();
    });
})();
