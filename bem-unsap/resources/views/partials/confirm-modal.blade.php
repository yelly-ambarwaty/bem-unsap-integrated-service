<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title" hidden>
    <div class="modal__backdrop" data-close-modal="confirm-modal"></div>
    <div class="modal__dialog modal__dialog--login" style="max-width: 460px;">
        <div class="modal__header modal__header--compact">
            <div>
                <span class="eyebrow eyebrow--dark" id="confirm-modal-badge">Konfirmasi Tindakan</span>
                <h2 id="confirm-modal-title">Lanjutkan Aksi Ini?</h2>
            </div>
            <button type="button" class="icon-btn" data-close-modal="confirm-modal" aria-label="Tutup dialog">&times;</button>
        </div>
        <div class="modal__body">
            <p class="confirm-message" id="confirm-modal-message"></p>
        </div>
        <div class="modal__footer">
            <button type="button" class="btn btn--ghost-dark btn--sm" data-close-modal="confirm-modal" id="confirm-modal-cancel">Batal</button>
            <button type="button" class="btn btn--navy btn--sm" id="confirm-modal-ok">Ya, Lanjutkan</button>
        </div>
    </div>
</div>
