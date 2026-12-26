<?php

namespace App\Http\Controllers\Ormawa;

use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ormawa\ReviseSuratRequest;
use App\Http\Requests\Ormawa\StoreSuratRequest;
use App\Models\SuratOrmawa;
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
     * Display authenticated Pengurus Ormawa dashboard with live MariaDB letter stats.
     */
    public function dashboard(Request $request): View
    {
        Gate::authorize('viewAny', SuratOrmawa::class);

        $userId = $request->user()->id_user;

        $countsByStatus = SuratOrmawa::query()
            ->where('id_user', $userId)
            ->selectRaw('status_terkini, COUNT(*) as aggregate')
            ->groupBy('status_terkini')
            ->pluck('aggregate', 'status_terkini');

        $stats = [
            'total' => (int) $countsByStatus->sum(),
            'terkirim' => (int) ($countsByStatus->get(LetterStatus::TERKIRIM->value) ?? 0),
            'peninjauan' => (int) ($countsByStatus->get(LetterStatus::DALAM_PENINJAUAN->value) ?? 0),
            'revisi' => (int) ($countsByStatus->get(LetterStatus::PERLU_REVISI->value) ?? 0),
            'disetujui' => (int) ($countsByStatus->get(LetterStatus::DISETUJUI->value) ?? 0),
        ];

        $recentLetters = SuratOrmawa::query()
            ->where('id_user', $userId)
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->limit(5)
            ->get();

        $revisionLetters = SuratOrmawa::query()
            ->where('id_user', $userId)
            ->where('status_terkini', LetterStatus::PERLU_REVISI->value)
            ->with(['trackingSurat' => fn ($q) => $q->orderByDesc('waktu_update')->orderByDesc('id_tracking')])
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->get();

        return view('ormawa.dashboard', [
            'stats' => $stats,
            'recentLetters' => $recentLetters,
            'revisionLetters' => $revisionLetters,
        ]);
    }

    /**
     * List letters belonging strictly to the authenticated Pengurus Ormawa.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SuratOrmawa::class);

        $statusFilter = LetterStatus::tryFrom((string) $request->query('status', ''));
        $categoryFilter = LetterCategory::tryFrom((string) $request->query('jenis', ''));
        $search = trim((string) $request->query('q', ''));

        $letters = SuratOrmawa::query()
            ->where('id_user', $request->user()->id_user)
            ->when($statusFilter !== null, fn ($q) => $q->where('status_terkini', $statusFilter->value))
            ->when($categoryFilter !== null, fn ($q) => $q->where('jenis_surat', $categoryFilter->value))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nomor_surat', 'like', $like)
                        ->orWhere('perihal', 'like', $like);
                });
            })
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('id_surat')
            ->paginate((int) config('esurat.per_page', 10))
            ->withQueryString();

        return view('ormawa.surat.index', [
            'letters' => $letters,
            'statuses' => LetterStatus::cases(),
            'categories' => LetterCategory::cases(),
            'activeStatus' => $statusFilter?->value ?? '',
            'activeCategory' => $categoryFilter?->value ?? '',
            'search' => $search,
        ]);
    }

    /**
     * Show the E-Surat submission form for Ormawa.
     */
    public function create(): View
    {
        Gate::authorize('create', SuratOrmawa::class);

        return view('ormawa.surat.create', [
            'categories' => LetterCategory::cases(),
        ]);
    }

    /**
     * Handle new E-Surat submission and create initial tracking record.
     */
    public function store(StoreSuratRequest $request): RedirectResponse
    {
        $letter = $this->esuratService->submitLetter(
            $request->user(),
            $request->validated(),
            $request->file('file_surat_pdf')
        );

        return redirect()
            ->route('ormawa.surat.show', $letter)
            ->with('status_success', 'Pengajuan E-Surat berhasil dikirim dengan status Terkirim.');
    }

    /**
     * Display own letter details, document version history, and chronological tracking timeline.
     */
    public function show(SuratOrmawa $surat): View
    {
        Gate::authorize('view', $surat);

        $surat->load([
            'user:id_user,nama_lengkap,asal_organisasi,email',
            'approver:id_user,nama_lengkap',
            'trackingSurat.actor:id_user,id_role,nama_lengkap,asal_organisasi',
        ]);

        $versions = $this->esuratService->getVersionDocuments($surat);
        $latestRevisionNote = $surat->trackingSurat
            ->where('status_tahapan', LetterStatus::PERLU_REVISI)
            ->last()?->catatan_revisi;

        return view('ormawa.surat.show', [
            'surat' => $surat,
            'versions' => $versions,
            'latestRevisionNote' => $latestRevisionNote,
        ]);
    }

    /**
     * Render the dedicated revision upload view when an owned letter is in Perlu Revisi state.
     */
    public function reviseForm(SuratOrmawa $surat): View
    {
        Gate::authorize('view', $surat);

        $surat->load([
            'user:id_user,nama_lengkap,asal_organisasi,email',
            'trackingSurat.actor:id_user,id_role,nama_lengkap,asal_organisasi',
        ]);

        $versions = $this->esuratService->getVersionDocuments($surat);
        $latestRevisionNote = $surat->trackingSurat
            ->where('status_tahapan', LetterStatus::PERLU_REVISI)
            ->last()?->catatan_revisi;

        return view('ormawa.surat.revise', [
            'surat' => $surat,
            'versions' => $versions,
            'latestRevisionNote' => $latestRevisionNote,
            'canRevise' => Gate::allows('revise', $surat),
        ]);
    }

    /**
     * Upload a revised PDF version when the owned letter requires revision.
     */
    public function revise(ReviseSuratRequest $request, SuratOrmawa $surat): RedirectResponse
    {
        try {
            $updated = $this->esuratService->resubmitRevision(
                $surat,
                $request->user(),
                $request->file('file_revisi_pdf')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('ormawa.surat.show', $surat)
                ->withErrors(['file_revisi_pdf' => $e->getMessage()]);
        }

        return redirect()
            ->route('ormawa.surat.show', $updated)
            ->with('status_success', "Dokumen revisi versi {$updated->current_version} berhasil dikirim kembali (status: Terkirim).");
    }

    /**
     * Serve an owned PDF version inline or as attachment download via private storage.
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
     * Serve the approved validated PDF copy belonging strictly to the owning Ormawa.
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
     * Serve the Admin BEM reply PDF belonging strictly to the owning Ormawa.
     */
    public function downloadBalasan(SuratOrmawa $surat): BinaryFileResponse
    {
        Gate::authorize('downloadReplyDocument', $surat);

        return $this->esuratService->streamReplyDocument($surat);
    }
}
