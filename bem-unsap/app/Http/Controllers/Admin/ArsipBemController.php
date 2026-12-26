<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArchiveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArsipBemRequest;
use App\Models\ArsipBem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Throwable;

class ArsipBemController extends Controller
{
    private const DIRECTORY = 'arsip_bem';

    /**
     * Render the manual BEM archive upload form.
     */
    public function create(): View
    {
        Gate::authorize('create', ArsipBem::class);

        return view('admin.arsip.create', [
            'archiveTypes' => ArchiveType::cases(),
        ]);
    }

    /**
     * Store an uploaded BEM letter PDF privately and persist the ArsipBem record.
     */
    public function store(StoreArsipBemRequest $request): RedirectResponse
    {
        Gate::authorize('create', ArsipBem::class);

        $validated = $request->validated();
        $disk = Storage::disk('local');
        $filename = sprintf('%s-%s.pdf', now('UTC')->format('YmdHis'), Str::uuid()->toString());
        $storedPath = $disk->putFileAs(self::DIRECTORY, $request->file('file_pdf'), $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Gagal menyimpan berkas PDF ke penyimpanan privat.');
        }

        try {
            DB::transaction(function () use ($validated, $storedPath): void {
                ArsipBem::query()->create([
                    'nomor_surat' => $validated['nomor_surat'],
                    'perihal' => $validated['perihal'],
                    'jenis_arsip' => $validated['jenis_arsip'],
                    'tgl_surat' => $validated['tgl_surat'],
                    'file_pdf' => $storedPath,
                ]);
            });
        } catch (Throwable $e) {
            if ($disk->exists($storedPath)) {
                $disk->delete($storedPath);
            }
            throw $e;
        }

        return redirect()
            ->route('admin.arsip.index')
            ->with('status', 'Surat BEM berhasil diarsipkan.')
            ->with('arsip_tab', 'bem');
    }

    /**
     * Securely stream the private PDF belonging to a manual BEM archive entry.
     */
    public function download(Request $request, ArsipBem $arsip): BinaryFileResponse
    {
        Gate::authorize('download', $arsip);

        $relativePath = $this->sanitizeRelativePath($arsip->file_pdf);
        if ($relativePath === null) {
            abort(404, 'Berkas PDF arsip BEM tidak ditemukan.');
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            abort(404, 'Berkas PDF arsip BEM tidak ditemukan.');
        }

        $root = realpath($disk->path(self::DIRECTORY));
        $fullPath = realpath($disk->path($relativePath));

        if ($root === false || $fullPath === false || ! str_starts_with($fullPath, $root.DIRECTORY_SEPARATOR)) {
            abort(404, 'Berkas PDF arsip BEM tidak ditemukan.');
        }

        $slug = Str::slug($arsip->nomor_surat.'-'.$arsip->perihal) ?: ('arsip-bem-'.$arsip->id);
        $downloadFilename = Str::limit($slug, 80, '').'.pdf';

        $headers = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ];

        if ($request->boolean('inline')) {
            return response()->file($fullPath, array_merge($headers, [
                'Content-Disposition' => "inline; filename=\"{$downloadFilename}\"",
            ]));
        }

        return response()->download($fullPath, $downloadFilename, $headers, ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    private function sanitizeRelativePath(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $clean = str_replace('\\', '/', trim($path));
        if (
            str_contains($clean, "\0") ||
            str_contains($clean, '..') ||
            ! str_starts_with($clean, self::DIRECTORY.'/') ||
            preg_match('/^'.preg_quote(self::DIRECTORY, '/').'\/[A-Za-z0-9._-]+$/', $clean) !== 1
        ) {
            return null;
        }

        return $clean;
    }
}
