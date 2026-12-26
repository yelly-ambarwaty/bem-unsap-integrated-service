<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArchiveType;
use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArchiveFilterRequest;
use App\Models\ArsipBem;
use App\Models\SuratOrmawa;
use App\Models\User;
use App\Services\ESuratService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveController extends Controller
{
    public function __construct(
        private readonly ESuratService $esuratService
    ) {}

    /**
     * Display the centralized Admin BEM letter archive with validated search and filters.
     */
    public function index(ArchiveFilterRequest $request): View
    {
        Gate::authorize('viewArchive', SuratOrmawa::class);

        $filters = $request->validated();
        $letters = $this->esuratService->buildArchiveQuery($filters)
            ->paginate((int) config('esurat.per_page', 10))
            ->withQueryString();

        $organizations = User::query()
            ->whereNotNull('asal_organisasi')
            ->where('asal_organisasi', '!=', '')
            ->distinct()
            ->orderBy('asal_organisasi')
            ->pluck('asal_organisasi');

        $bemSearch = trim((string) $request->query('bem_q', ''));
        $bemJenis = ArchiveType::tryFrom((string) $request->query('bem_jenis', ''))?->value ?? '';

        $bemArchives = ArsipBem::query()
            ->when($bemJenis !== '', fn ($q) => $q->where('jenis_arsip', $bemJenis))
            ->when($bemSearch !== '', function ($q) use ($bemSearch): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $bemSearch);
                $like = '%' . $escaped . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nomor_surat', 'like', $like)
                        ->orWhere('perihal', 'like', $like);
                });
            })
            ->orderByDesc('tgl_surat')
            ->orderByDesc('id')
            ->paginate((int) config('esurat.per_page', 10), ['*'], 'bem_page')
            ->withQueryString();

        return view('admin.arsip.index', [
            'letters' => $letters,
            'bemArchives' => $bemArchives,
            'archiveTypes' => ArchiveType::cases(),
            'bemFilters' => [
                'bem_q' => $bemSearch,
                'bem_jenis' => $bemJenis,
            ],
            'organizations' => $organizations,
            'categories' => LetterCategory::cases(),
            'statuses' => LetterStatus::cases(),
            'filters' => [
                'q' => (string) ($filters['q'] ?? ''),
                'org' => (string) ($filters['org'] ?? ''),
                'jenis' => (string) ($filters['jenis'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
                'date_from' => (string) ($filters['date_from'] ?? ''),
                'date_to' => (string) ($filters['date_to'] ?? ''),
                'sort' => (string) ($filters['sort'] ?? 'desc'),
            ],
        ]);
    }

    /**
     * Stream a UTF-8 CSV export containing metadata matching active archive filters.
     */
    public function exportCsv(ArchiveFilterRequest $request): StreamedResponse
    {
        Gate::authorize('viewArchive', SuratOrmawa::class);

        $filters = $request->validated();
        $query = $this->esuratService->buildArchiveQuery($filters);
        $stamp = now('Asia/Jakarta')->format('Y-m-d');
        $filename = "arsip-esurat-bem-unsap-{$stamp}.csv";

        $headers = [
            'ID Surat',
            'Nomor Surat',
            'Jenis Surat',
            'Perihal',
            'Asal Organisasi',
            'Penanggung Jawab',
            'Tanggal Pengajuan (WIB)',
            'Versi Terkini',
            'Status Terkini',
            'Status Pengarsipan',
            'Tanggal Disetujui (WIB)',
            'Catatan BEM',
            'Status Salinan Tervalidasi',
        ];

        return response()->streamDownload(function () use ($query, $headers): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            // UTF-8 BOM so Microsoft Excel reads UTF-8 characters properly.
            fwrite($output, "\xEF\xBB\xBF");
            
            // PERBAIKAN: Menggunakan titik koma (;) sebagai pemisah untuk Excel Indonesia
            fputcsv($output, $headers, ';', '"', '');

            $query->chunk(200, function ($chunk) use ($output): void {
                foreach ($chunk as $letter) {
                    fputcsv($output, $this->esuratService->formatArchiveCsvRow($letter), ';', '"', '');
                }
            });

            fflush($output);
            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}