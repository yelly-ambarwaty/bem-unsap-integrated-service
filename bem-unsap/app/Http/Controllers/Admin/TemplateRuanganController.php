<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInformasiRuanganRequest;
use App\Http\Requests\Admin\UpdateInformasiRuanganRequest;
use App\Models\InformasiRuangan;
use App\Services\PortalStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TemplateRuanganController extends Controller
{
    public function __construct(
        private readonly PortalStorageService $storageService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', InformasiRuangan::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $templates = InformasiRuangan::query()
            ->with('user:id_user,nama_lengkap')
            ->when($status === 'published', fn ($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn ($q) => $q->where('is_published', false))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nama_fakultas', 'like', $like)
                        ->orWhere('judul_template', 'like', $like)
                        ->orWhere('ketentuan_umum', 'like', $like);
                });
            })
            ->orderBy('nama_fakultas')
            ->orderByDesc('id_info')
            ->paginate(10)
            ->withQueryString();

        return view('admin.template.index', [
            'templates' => $templates,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', InformasiRuangan::class);

        return view('admin.template.create');
    }

    public function store(StoreInformasiRuanganRequest $request): RedirectResponse
    {
        Gate::authorize('create', InformasiRuangan::class);

        $validated = $request->validated();
        $storedPath = $this->storageService->storeRoomTemplate($request->file('file_template_surat'));

        try {
            DB::transaction(function () use ($validated, $request, $storedPath): void {
                InformasiRuangan::query()->create([
                    'id_user' => Auth::id(),
                    'nama_fakultas' => $validated['nama_fakultas'],
                    'judul_template' => $validated['judul_template'],
                    'ketentuan_umum' => $validated['ketentuan_umum'],
                    'file_template_surat' => $storedPath,
                    'tgl_diperbarui' => now('UTC'),
                    'is_published' => $request->boolean('is_published', true),
                ]);
            });
        } catch (\Throwable $e) {
            $this->storageService->deleteOrphanedPath($storedPath, PortalStorageService::TEMPLATE_PREFIX);
            throw $e;
        }

        return redirect()
            ->route('admin.template.index')
            ->with('status', 'Informasi ruangan & template surat berhasil ditambahkan.');
    }

    public function edit(InformasiRuangan $info): View
    {
        Gate::authorize('update', $info);

        return view('admin.template.edit', [
            'info' => $info,
        ]);
    }

    public function update(UpdateInformasiRuanganRequest $request, InformasiRuangan $info): RedirectResponse
    {
        Gate::authorize('update', $info);

        $validated = $request->validated();
        $oldPath = $info->file_template_surat;
        $newPath = null;
        $nextPath = $oldPath;

        if ($request->hasFile('file_template_surat')) {
            $newPath = $this->storageService->storeRoomTemplate($request->file('file_template_surat'));
            $nextPath = $newPath;
        }

        try {
            DB::transaction(function () use ($info, $validated, $request, $nextPath): void {
                $info->update([
                    'id_user' => Auth::id(),
                    'nama_fakultas' => $validated['nama_fakultas'],
                    'judul_template' => $validated['judul_template'],
                    'ketentuan_umum' => $validated['ketentuan_umum'],
                    'file_template_surat' => $nextPath,
                    'tgl_diperbarui' => now('UTC'),
                    'is_published' => $request->boolean('is_published', false),
                ]);
            });
        } catch (\Throwable $e) {
            $this->storageService->deleteOrphanedPath($newPath, PortalStorageService::TEMPLATE_PREFIX);
            throw $e;
        }

        if ($newPath !== null && $oldPath !== $nextPath) {
            $this->storageService->deleteRoomTemplateIfUnreferenced($oldPath);
        }

        return redirect()
            ->route('admin.template.edit', $info)
            ->with('status', 'Informasi ruangan & template surat berhasil diperbarui.');
    }

    public function togglePublish(InformasiRuangan $info): RedirectResponse
    {
        Gate::authorize('update', $info);

        $nextPublished = ! (bool) $info->is_published;
        $info->update([
            'id_user' => Auth::id(),
            'is_published' => $nextPublished,
            'tgl_diperbarui' => now('UTC'),
        ]);

        return back()->with(
            'status',
            $nextPublished
                ? 'Template ruangan diterbitkan di direktori publik.'
                : 'Template ruangan disembunyikan (Draf).'
        );
    }

    public function destroy(InformasiRuangan $info): RedirectResponse
    {
        Gate::authorize('delete', $info);

        $oldPath = $info->file_template_surat;

        DB::transaction(function () use ($info): void {
            $info->delete();
        });

        $this->storageService->deleteRoomTemplateIfUnreferenced($oldPath);

        return redirect()
            ->route('admin.template.index')
            ->with('status', 'Data template ruangan berhasil dihapus.');
    }

    /**
     * Allow Admin BEM to download/verify even unpublished template files.
     */
    public function download(InformasiRuangan $info): BinaryFileResponse
    {
        Gate::authorize('view', $info);

        return $this->storageService->downloadRoomTemplateResponse(
            $info->file_template_surat,
            $info->nama_fakultas . '-' . $info->judul_template
        );
    }
}
