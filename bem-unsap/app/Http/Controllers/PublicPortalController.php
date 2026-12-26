<?php

namespace App\Http\Controllers;

use App\Enums\ContentCategory;
use App\Models\InformasiRuangan;
use App\Models\ProfilBem;
use App\Services\PortalStorageService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicPortalController extends Controller
{
    public function __construct(
        private readonly PortalStorageService $storageService
    ) {}

    public function home(): View
    {
        $publishedProfiles = ProfilBem::query()
            ->where('is_published', true)
            ->whereIn('kategori_konten', [
                ContentCategory::VISI_MISI->value,
                ContentCategory::STRUKTUR_KABINET->value,
                ContentCategory::KONTAK->value,
            ])
            ->orderBy('id_profil')
            ->get()
            ->groupBy(fn (ProfilBem $item) => $item->kategori_konten instanceof ContentCategory
                ? $item->kategori_konten->value
                : (string) $item->kategori_konten);

        $latestNews = ProfilBem::query()
            ->where('is_published', true)
            ->where('kategori_konten', ContentCategory::BERITA->value)
            ->orderByDesc('created_at')
            ->orderByDesc('id_profil')
            ->limit(3)
            ->get();

        $upcomingAgendas = ProfilBem::query()
            ->where('is_published', true)
            ->where('kategori_konten', ContentCategory::AGENDA->value)
            ->orderBy('tanggal_agenda')
            ->orderBy('id_profil')
            ->limit(4)
            ->get();

        $roomTemplates = InformasiRuangan::query()
            ->where('is_published', true)
            ->orderBy('nama_fakultas')
            ->orderByDesc('id_info')
            ->limit(6)
            ->get();

        return view('welcome', [
            'visiMisi' => $publishedProfiles->get(ContentCategory::VISI_MISI->value, collect()),
            'strukturKabinet' => $publishedProfiles->get(ContentCategory::STRUKTUR_KABINET->value, collect())->take(4),
            'kontak' => $publishedProfiles->get(ContentCategory::KONTAK->value, collect()),
            'latestNews' => $latestNews,
            'upcomingAgendas' => $upcomingAgendas,
            'roomTemplates' => $roomTemplates,
        ]);
    }

    public function layananEsurat(): View
    {
        return view('public.layanan-esurat');
    }

    public function profil(): View
    {
        $items = ProfilBem::query()
            ->where('is_published', true)
            ->whereIn('kategori_konten', [
                ContentCategory::VISI_MISI->value,
                ContentCategory::STRUKTUR_KABINET->value,
                ContentCategory::KONTAK->value,
            ])
            ->orderBy('id_profil')
            ->get()
            ->groupBy(fn (ProfilBem $item) => $item->kategori_konten instanceof ContentCategory
                ? $item->kategori_konten->value
                : (string) $item->kategori_konten);

        return view('public.profil', [
            'visiMisi' => $items->get(ContentCategory::VISI_MISI->value, collect()),
            'strukturKabinet' => $items->get(ContentCategory::STRUKTUR_KABINET->value, collect()),
            'kontak' => $items->get(ContentCategory::KONTAK->value, collect()),
        ]);
    }

    public function berita(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $articles = ProfilBem::query()
            ->where('is_published', true)
            ->where('kategori_konten', ContentCategory::BERITA->value)
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('judul', 'like', $like)
                        ->orWhere('isi_konten', 'like', $like);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_profil')
            ->paginate(9)
            ->withQueryString();

        return view('public.berita', [
            'articles' => $articles,
            'search' => $search,
        ]);
    }

    public function beritaShow(ProfilBem $profil): View
    {
        $category = $profil->kategori_konten instanceof ContentCategory
            ? $profil->kategori_konten->value
            : (string) $profil->kategori_konten;

        if (! (bool) $profil->is_published || $category !== ContentCategory::BERITA->value) {
            abort(404);
        }

        $relatedArticles = ProfilBem::query()
            ->where('is_published', true)
            ->where('kategori_konten', ContentCategory::BERITA->value)
            ->where('id_profil', '!=', $profil->id_profil)
            ->orderByDesc('created_at')
            ->orderByDesc('id_profil')
            ->limit(2)
            ->get();

        return view('public.berita-detail', [
            'article' => $profil,
            'relatedArticles' => $relatedArticles,
        ]);
    }

    public function kalender(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $agendas = ProfilBem::query()
            ->where('is_published', true)
            ->where('kategori_konten', ContentCategory::AGENDA->value)
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('judul', 'like', $like)
                        ->orWhere('isi_konten', 'like', $like);
                });
            })
            ->orderBy('tanggal_agenda')
            ->orderBy('id_profil')
            ->paginate(15)
            ->withQueryString();

        $calendarEvents = ProfilBem::query()
            ->where('is_published', true)
            ->where('kategori_konten', ContentCategory::AGENDA->value)
            ->whereNotNull('tanggal_agenda')
            ->orderBy('tanggal_agenda')
            ->orderBy('id_profil')
            ->get(['id_profil', 'judul', 'isi_konten', 'tanggal_agenda'])
            ->map(fn (ProfilBem $item) => [
                'id' => $item->id_profil,
                'judul' => $item->judul,
                'isi_konten' => $item->isi_konten,
                'date' => $item->tanggal_agenda?->format('Y-m-d'),
                'date_label' => $item->tanggal_agenda?->translatedFormat('d F Y') ?? '-',
            ])
            ->values();

        return view('public.kalender', [
            'agendas' => $agendas,
            'calendarEvents' => $calendarEvents,
            'search' => $search,
        ]);
    }

    public function template(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $templates = InformasiRuangan::query()
            ->where('is_published', true)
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

        return view('public.template', [
            'templates' => $templates,
            'search' => $search,
        ]);
    }

    public function downloadTemplate(InformasiRuangan $info): BinaryFileResponse
    {
        if (! (bool) $info->is_published) {
            abort(404);
        }

        return $this->storageService->downloadRoomTemplateResponse(
            $info->file_template_surat,
            $info->nama_fakultas . '-' . $info->judul_template
        );
    }

    public function media(ProfilBem $profil): BinaryFileResponse
    {
        if (! (bool) $profil->is_published || empty($profil->lampiran_media)) {
            abort(404);
        }

        return $this->storageService->inlineImageResponse($profil->lampiran_media);
    }
}
