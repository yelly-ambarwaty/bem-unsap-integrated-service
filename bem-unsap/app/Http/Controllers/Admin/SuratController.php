<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveSuratRequest;
use App\Http\Requests\Admin\RequestRevisionNoteRequest;
use App\Models\InformasiRuangan;
use App\Models\Role;
use App\Models\SuratOrmawa;
use App\Models\User;
use App\Services\ESuratService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuratController extends Controller
{
    public function __construct(
        private readonly ESuratService $esuratService
    ) {}

    /**
     * Display Admin BEM overview dashboard powered by live MariaDB aggregates.
     */
    public function dashboard(): View
    {
        Gate::authorize('viewAny', SuratOrmawa::class);

        $countsByStatus = SuratOrmawa::query()
            ->selectRaw('status_terkini, COUNT(*) as aggregate')
            ->groupBy('status_terkini')
            ->pluck('aggregate', 'status_terkini');

        $ormawaRoleId = Role::query()
            ->where('nama_role', RoleName::ORMAWA->value)
            ->value('id_role');

        $stats = [
            'total' => (int) $countsByStatus->sum(),
            'terkirim' => (int) ($countsByStatus->get(LetterStatus::TERKIRIM->value) ?? 0),
            'peninjauan' => (int) ($countsByStatus->get(LetterStatus::DALAM_PENINJAUAN->value) ?? 0),
            'revisi' => (int) ($countsByStatus->get(LetterStatus::PERLU_REVISI->value) ?? 0),
            'disetujui' => (int) ($countsByStatus->get(LetterStatus::DISETUJUI->value) ?? 0),
            'active_ormawa' => $ormawaRoleId
                ? (int) User::query()->where('id_role', $ormawaRoleId)->where('is_active', true)->count()
                : 0,
            'published_templates' => (int) InformasiRuangan::query()->where('is_published', true)->count(),
        ];

        $recentLetters = SuratOrmawa::query()
            ->with('user:id_user,nama_lengkap,asal_organisasi')
            ->where('is_archived', false)
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->limit(5)
            ->get();

        $pendingQueue = SuratOrmawa::query()
            ->with('user:id_user,nama_lengkap,asal_organisasi')
            ->where('is_archived', false)
            ->whereIn('status_terkini', [LetterStatus::TERKIRIM->value, LetterStatus::DALAM_PENINJAUAN->value])
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->limit(5)
            ->get();

        $waitingRevision = SuratOrmawa::query()
            ->with('user:id_user,nama_lengkap,asal_organisasi')
            ->where('is_archived', false)
            ->where('status_terkini', LetterStatus::PERLU_REVISI->value)
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentLetters' => $recentLetters,
            'pendingQueue' => $pendingQueue,
            'waitingRevision' => $waitingRevision,
        ]);
    }

    /**
     * List all incoming E-Surat submissions for Admin BEM review.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SuratOrmawa::class);

        $statusFilter = LetterStatus::tryFrom((string) $request->query('status', ''));
        $categoryFilter = LetterCategory::tryFrom((string) $request->query('jenis', ''));
        $search = trim((string) $request->query('q', ''));

        $letters = SuratOrmawa::query()
            ->with('user:id_user,nama_lengkap,asal_organisasi,email')
            ->where('is_archived', false)
            ->when($statusFilter !== null, fn ($q) => $q->where('status_terkini', $statusFilter->value))
            ->when($categoryFilter !== null, fn ($q) => $q->where('jenis_surat', $categoryFilter->value))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nomor_surat', 'like', $like)
                        ->orWhere('perihal', 'like', $like)
                        ->orWhereHas('user', fn ($uq) => $uq->where('asal_organisasi', 'like', $like));
                });
            })
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->paginate((int) config('esurat.per_page', 10))
            ->withQueryString();

        return view('admin.surat.index', [
            'letters' => $letters,
            'statuses' => LetterStatus::cases(),
            'categories' => LetterCategory::cases(),
            'activeStatus' => $statusFilter?->value ?? '',
            'activeCategory' => $categoryFilter?->value ?? '',
            'search' => $search,
        ]);
    }

    /**
     * Show letter details, tracking history, and inline PDF preview without changing status.
     */
    public function show(Request $request, SuratOrmawa $surat): View
    {
        Gate::authorize('view', $surat);

        $surat->load([
            'user:id_user,nama_lengkap,asal_organisasi,email',
            'approver:id_user,nama_lengkap',
            'trackingSurat.actor:id_user,id_role,nama_lengkap,asal_organisasi',
        ]);

        $versions = $this->esuratService->getVersionDocuments($surat);
        $requestedVersion = (int) $request->query('versi', (int) $surat->current_version);
        $previewVersion = ($requestedVersion >= 1 && $requestedVersion <= (int) $surat->current_version)
            ? $requestedVersion
            : (int) $surat->current_version;

        return view('admin.surat.show', [
            'surat' => $surat,
            'versions' => $versions,
            'previewVersion' => $previewVersion,
        ]);
    }

    /**
     * Transition a Terkirim letter into Dalam Peninjauan.
     */
    public function startReview(Request $request, SuratOrmawa $surat): RedirectResponse
    {
        Gate::authorize('startReview', $surat);

        try {
            $updated = $this->esuratService->startReview($surat, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.surat.show', $surat)
                ->withErrors(['workflow' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.surat.show', $updated)
            ->with('status_success', 'Peninjauan dokumen dimulai (status: Dalam Peninjauan).');
    }

    /**
     * Return a Dalam Peninjauan letter to Perlu Revisi with required revision note.
     */
    public function requestRevision(RequestRevisionNoteRequest $request, SuratOrmawa $surat): RedirectResponse
    {
        try {
            $updated = $this->esuratService->requestRevision(
                $surat,
                $request->user(),
                (string) $request->validated('catatan_revisi')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.surat.show', $surat)
                ->withErrors(['catatan_revisi' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.surat.show', $updated)
            ->with('status_success', 'Permintaan revisi dan catatan perbaikan telah dikirim kepada Ormawa.');
    }

    /**
     * Serve any stored letter PDF version inline or as attachment download via private storage.
     */
    public function document(Request $request, SuratOrmawa $surat, int $version): BinaryFileResponse
    {
        Gate::authorize('downloadDocument', $surat);

        return $this->esuratService->streamDocument(
            $surat,
            $version,
            $request->boolean('download')
        );
    }

    /**
     * Atomically approve the reviewed letter and generate a validated PDF copy.
     */
    public function approve(ApproveSuratRequest $request, SuratOrmawa $surat): RedirectResponse
    {
        $expectedVersion = $request->validated('expected_version');
        $catatanBem = $request->validated('catatan_bem');
        $replyPdf = $request->file('file_surat_balasan');

        try {
            $updated = $this->esuratService->approveLetter(
                $surat,
                $request->user(),
                $expectedVersion !== null ? (int) $expectedVersion : null,
                is_string($catatanBem) ? $catatanBem : null,
                $replyPdf
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.surat.show', $surat)
                ->withErrors(['workflow' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.surat.show', $updated)
            ->with('status_success', "Surat versi {$updated->current_version} telah Disetujui dan salinan PDF tervalidasi internal berhasil dibuat.");
    }

    /**
     * Serve the validated approved PDF inline or as download via private storage.
     */
    public function approvedDocument(Request $request, SuratOrmawa $surat): BinaryFileResponse
    {
        Gate::authorize('downloadApprovedDocument', $surat);

        return $this->esuratService->streamApprovedDocument(
            $surat,
            $request->boolean('download')
        );
    }

    /**
     * Serve the Admin BEM reply PDF attached during approval.
     */
    public function downloadBalasan(SuratOrmawa $surat): BinaryFileResponse
    {
        Gate::authorize('downloadReplyDocument', $surat);

        return $this->esuratService->streamReplyDocument($surat);
    }

    /**
     * Toggle whether an E-Surat is archived from the active incoming queue without deleting data.
     */
    public function toggleArchive(SuratOrmawa $surat): RedirectResponse
    {
        Gate::authorize('toggleArchive', $surat);

        $nextArchived = ! (bool) $surat->is_archived;
        $surat->update(['is_archived' => $nextArchived]);

        return back()->with(
            'status_success',
            $nextArchived
                ? 'Surat berhasil diarsipkan dari daftar surat aktif.'
                : 'Surat berhasil dikembalikan ke daftar surat aktif.'
        );
    }
}
