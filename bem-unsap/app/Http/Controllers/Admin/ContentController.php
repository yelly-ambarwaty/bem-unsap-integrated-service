<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProfilBemRequest;
use App\Http\Requests\Admin\UpdateProfilBemRequest;
use App\Models\ProfilBem;
use App\Services\PortalStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ContentController extends Controller
{
    /**
     * Human-readable labels for the five fixed ContentCategory values.
     *
     * @return array<string, string>
     */
    public static function categoryLabels(): array
    {
        return [
            ContentCategory::VISI_MISI->value => 'Visi & Misi',
            ContentCategory::STRUKTUR_KABINET->value => 'Struktur Kabinet',
            ContentCategory::KONTAK->value => 'Kontak BEM',
            ContentCategory::BERITA->value => 'Berita & Pengumuman',
            ContentCategory::AGENDA->value => 'Agenda Proker',
        ];
    }

    /**
     * Category-specific page heading, eyebrow, and description metadata.
     *
     * @return array<string, array{title: string, eyebrow: string, subtitle: string}>
     */
    private static function categoryPageMeta(): array
    {
        return [
            ContentCategory::VISI_MISI->value => [
                'title' => 'Kelola Visi & Misi',
                'eyebrow' => 'Visi & Misi',
                'subtitle' => 'Kelola pernyataan visi dan misi resmi kabinet BEM UNSAP pada portal publik.',
            ],
            ContentCategory::STRUKTUR_KABINET->value => [
                'title' => 'Kelola Struktur Kabinet',
                'eyebrow' => 'Struktur Kabinet',
                'subtitle' => 'Kelola susunan pimpinan, kementerian, dan biro kabinet BEM UNSAP.',
            ],
            ContentCategory::KONTAK->value => [
                'title' => 'Kelola Kontak BEM',
                'eyebrow' => 'Kontak BEM',
                'subtitle' => 'Kelola alamat sekretariat, email, WhatsApp, dan saluran kontak resmi BEM UNSAP.',
            ],
            ContentCategory::BERITA->value => [
                'title' => 'Kelola Berita & Pengumuman',
                'eyebrow' => 'Berita & Pengumuman',
                'subtitle' => 'Buat, sunting, terbitkan, atau sembunyikan berita kegiatan dan pengumuman BEM UNSAP.',
            ],
            ContentCategory::AGENDA->value => [
                'title' => 'Kelola Agenda Proker',
                'eyebrow' => 'Agenda Proker',
                'subtitle' => 'Kelola jadwal agenda program kerja resmi BEM UNSAP pada kalender publik.',
            ],
        ];
    }

    public function __construct(
        private readonly PortalStorageService $storageService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProfilBem::class);

        $kategori = ContentCategory::tryFrom((string) $request->query('kategori', ''))?->value;
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $items = ProfilBem::query()
            ->with('user:id_user,nama_lengkap')
            ->when($kategori !== null, fn ($q) => $q->where('kategori_konten', $kategori))
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('judul', 'like', $like)
                        ->orWhere('isi_konten', 'like', $like);
                });
            })
            ->orderByDesc('id_profil')
            ->paginate(12)
            ->withQueryString();

        $labels = self::categoryLabels();
        $meta = $kategori !== null
            ? (self::categoryPageMeta()[$kategori] ?? null)
            : null;

        return view('admin.konten.index', [
            'items' => $items,
            'categories' => ContentCategory::cases(),
            'categoryLabels' => $labels,
            'kategori' => $kategori,
            'activeCategory' => $kategori ?? '',
            'pageTitle' => $meta['title'] ?? 'Kelola Semua Konten',
            'eyebrow' => $meta['eyebrow'] ?? 'CMS Portal Publik',
            'subtitle' => $meta['subtitle'] ?? 'Kelola konten terpublikasi untuk Visi & Misi, Struktur Kabinet, Kontak BEM, Berita, dan Agenda Proker.',
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function profilKabinet(): RedirectResponse
    {
        return redirect()->route('admin.konten.index', ['kategori' => ContentCategory::VISI_MISI->value]);
    }

    public function berita(): RedirectResponse
    {
        return redirect()->route('admin.konten.index', ['kategori' => ContentCategory::BERITA->value]);
    }

    public function kalender(): RedirectResponse
    {
        return redirect()->route('admin.konten.index', ['kategori' => ContentCategory::AGENDA->value]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ProfilBem::class);

        $kategori = ContentCategory::tryFrom((string) $request->query('kategori', ''))?->value;

        return view('admin.konten.create', [
            'categories' => ContentCategory::cases(),
            'categoryLabels' => self::categoryLabels(),
            'kategori' => $kategori,
            'defaultCategory' => $kategori ?? ContentCategory::VISI_MISI->value,
        ]);
    }

    public function store(StoreProfilBemRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProfilBem::class);

        $validated = $request->validated();
        $mediaPath = null;

        if ($request->hasFile('lampiran_media')) {
            $mediaPath = $this->storageService->storeContentImage($request->file('lampiran_media'));
        }

        try {
            DB::transaction(function () use ($validated, $request, $mediaPath): void {
                ProfilBem::query()->create([
                    'id_user' => Auth::id(),
                    'kategori_konten' => $validated['kategori_konten'],
                    'judul' => $validated['judul'],
                    'isi_konten' => $validated['isi_konten'],
                    'tanggal_agenda' => $validated['tanggal_agenda'] ?? null,
                    'lampiran_media' => $mediaPath,
                    'is_published' => $request->boolean('is_published', true),
                ]);
            });
        } catch (\Throwable $e) {
            $this->storageService->deleteOrphanedPath($mediaPath, PortalStorageService::CONTENT_MEDIA_PREFIX);
            throw $e;
        }

        return redirect()
            ->route('admin.konten.index', ['kategori' => $validated['kategori_konten']])
            ->with('status', 'Konten portal berhasil ditambahkan.');
    }

    public function edit(ProfilBem $profil): View
    {
        Gate::authorize('update', $profil);

        return view('admin.konten.edit', [
            'profil' => $profil,
            'categories' => ContentCategory::cases(),
            'categoryLabels' => self::categoryLabels(),
        ]);
    }

    public function update(UpdateProfilBemRequest $request, ProfilBem $profil): RedirectResponse
    {
        Gate::authorize('update', $profil);

        $validated = $request->validated();
        $oldMediaPath = $profil->lampiran_media;
        $newMediaPath = null;
        $nextMediaPath = $oldMediaPath;

        if ($request->hasFile('lampiran_media')) {
            $newMediaPath = $this->storageService->storeContentImage($request->file('lampiran_media'));
            $nextMediaPath = $newMediaPath;
        } elseif ($request->boolean('remove_media')) {
            $nextMediaPath = null;
        }

        try {
            DB::transaction(function () use ($profil, $validated, $request, $nextMediaPath): void {
                $profil->update([
                    'id_user' => Auth::id(),
                    'kategori_konten' => $validated['kategori_konten'],
                    'judul' => $validated['judul'],
                    'isi_konten' => $validated['isi_konten'],
                    'tanggal_agenda' => $validated['tanggal_agenda'] ?? null,
                    'lampiran_media' => $nextMediaPath,
                    'is_published' => $request->boolean('is_published', false),
                ]);
            });
        } catch (\Throwable $e) {
            $this->storageService->deleteOrphanedPath($newMediaPath, PortalStorageService::CONTENT_MEDIA_PREFIX);
            throw $e;
        }

        if ($oldMediaPath !== null && $oldMediaPath !== $nextMediaPath) {
            $this->storageService->deleteContentImageIfUnreferenced($oldMediaPath);
        }

        return redirect()
            ->route('admin.konten.edit', $profil)
            ->with('status', 'Konten portal berhasil diperbarui.');
    }

    public function togglePublish(ProfilBem $profil): RedirectResponse
    {
        Gate::authorize('update', $profil);

        $nextPublished = ! (bool) $profil->is_published;
        $profil->update(['is_published' => $nextPublished]);

        return back()->with(
            'status',
            $nextPublished
                ? 'Konten diterbitkan ke portal publik.'
                : 'Konten disembunyikan dari portal publik (Draf).'
        );
    }

    public function destroy(ProfilBem $profil): RedirectResponse
    {
        Gate::authorize('delete', $profil);

        $oldMediaPath = $profil->lampiran_media;
        $deletedCategory = $profil->kategori_konten instanceof ContentCategory
            ? $profil->kategori_konten->value
            : (string) $profil->kategori_konten;

        DB::transaction(function () use ($profil): void {
            $profil->delete();
        });

        $this->storageService->deleteContentImageIfUnreferenced($oldMediaPath);

        return redirect()
            ->route('admin.konten.index', ['kategori' => $deletedCategory])
            ->with('status', 'Konten portal berhasil dihapus.');
    }

    /**
     * Admin-authorized preview of attached media even while content is unpublished.
     */
    public function media(ProfilBem $profil): BinaryFileResponse
    {
        Gate::authorize('view', $profil);

        return $this->storageService->inlineImageResponse($profil->lampiran_media);
    }
}
