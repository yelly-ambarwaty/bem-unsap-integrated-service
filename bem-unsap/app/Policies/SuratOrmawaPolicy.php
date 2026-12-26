<?php

namespace App\Policies;

use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Models\SuratOrmawa;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SuratOrmawaPolicy
{
    /**
     * Active Admin BEM and Pengurus Ormawa accounts can access their respective letter listings.
     */
    public function viewAny(User $user): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        return $user->hasRole(RoleName::ADMIN) || $user->hasRole(RoleName::ORMAWA);
    }

    /**
     * Admin may view all letters; Ormawa may view only owned letters.
     */
    public function view(User $user, SuratOrmawa $surat): bool
    {
        if (! (bool) $user->is_active) {
            return false;
        }

        if ($user->hasRole(RoleName::ADMIN)) {
            return true;
        }

        return $user->hasRole(RoleName::ORMAWA) && (int) $surat->id_user === (int) $user->id_user;
    }

    /**
     * Only active Pengurus Ormawa accounts may submit letters.
     */
    public function create(User $user): bool
    {
        return (bool) $user->is_active && $user->hasRole(RoleName::ORMAWA);
    }

    /**
     * Only the owning active Ormawa account may resubmit a letter in Perlu Revisi status.
     */
    public function revise(User $user, SuratOrmawa $surat): Response|bool
    {
        if (! (bool) $user->is_active || ! $user->hasRole(RoleName::ORMAWA) || (int) $surat->id_user !== (int) $user->id_user) {
            return false;
        }

        if ($surat->status_terkini !== LetterStatus::PERLU_REVISI) {
            return Response::deny('Revisi hanya diperbolehkan untuk surat berstatus Perlu Revisi.');
        }

        return true;
    }

    /**
     * Only active Admin BEM may move a Terkirim letter into Dalam Peninjauan.
     */
    public function startReview(User $user, SuratOrmawa $surat): Response|bool
    {
        if (! (bool) $user->is_active || ! $user->hasRole(RoleName::ADMIN)) {
            return false;
        }

        if ($surat->status_terkini !== LetterStatus::TERKIRIM) {
            return Response::deny('Peninjauan hanya dapat dimulai untuk surat berstatus Terkirim.');
        }

        return true;
    }

    /**
     * Only active Admin BEM may request revision when status is Dalam Peninjauan.
     */
    public function requestRevision(User $user, SuratOrmawa $surat): Response|bool
    {
        if (! (bool) $user->is_active || ! $user->hasRole(RoleName::ADMIN)) {
            return false;
        }

        if ($surat->status_terkini !== LetterStatus::DALAM_PENINJAUAN) {
            return Response::deny('Permintaan revisi hanya diperbolehkan saat status Dalam Peninjauan.');
        }

        return true;
    }

    /**
     * Only active Admin BEM may approve a Dalam Peninjauan letter.
     */
    public function approve(User $user, SuratOrmawa $surat): Response|bool
    {
        if (! (bool) $user->is_active || ! $user->hasRole(RoleName::ADMIN)) {
            return false;
        }

        if ($surat->status_terkini !== LetterStatus::DALAM_PENINJAUAN) {
            return Response::deny('Persetujuan hanya diperbolehkan untuk surat berstatus Dalam Peninjauan.');
        }

        return true;
    }

    /**
     * Authorized access to preview/download PDF versions mirrors letter view authorization.
     */
    public function downloadDocument(User $user, SuratOrmawa $surat): bool
    {
        return $this->view($user, $surat);
    }

    /**
     * Only Admin or the owning Ormawa may access the validated PDF once Disetujui.
     */
    public function downloadApprovedDocument(User $user, SuratOrmawa $surat): bool
    {
        return $this->view($user, $surat)
            && $surat->status_terkini === LetterStatus::DISETUJUI
            && is_string($surat->file_tervalidasi_pdf)
            && $surat->file_tervalidasi_pdf !== '';
    }

    /**
     * Only active Admin or the owning Ormawa may access an attached BEM reply PDF.
     */
    public function downloadReplyDocument(User $user, SuratOrmawa $surat): bool
    {
        return $this->view($user, $surat)
            && is_string($surat->file_surat_balasan)
            && $surat->file_surat_balasan !== '';
    }

    /**
     * Only active Admin BEM may browse and export the centralized letter archive.
     */
    public function viewArchive(User $user): bool
    {
        return (bool) $user->is_active && $user->hasRole(RoleName::ADMIN);
    }

    /**
     * Only active Admin BEM may archive or unarchive E-Surat records.
     */
    public function toggleArchive(User $user, SuratOrmawa $surat): bool
    {
        return (bool) $user->is_active && $user->hasRole(RoleName::ADMIN);
    }
}
