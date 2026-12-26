<?php

namespace Tests\Feature;

use App\Enums\ContentCategory;
use App\Enums\RoleName;
use App\Models\ProfilBem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalContentAndKontakTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::query()->create([
            'nama_role' => RoleName::ADMIN->value,
            'deskripsi' => 'Admin BEM',
        ]);

        $this->admin = User::query()->create([
            'id_role' => $adminRole->id_role,
            'nama_lengkap' => 'Admin Sekretariat',
            'asal_organisasi' => 'BEM UNSAP',
            'email' => 'admin.konten@unsap.ac.id',
            'password' => Hash::make('AdminPass123'),
            'is_active' => true,
        ]);
    }

    public function test_admin_content_forms_and_index_do_not_render_urutan_field(): void
    {
        $item = ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'Email Resmi BEM',
            'isi_konten' => 'bem@unsap.ac.id',
            'is_published' => true,
        ]);

        $indexResponse = $this->actingAs($this->admin)->get(route('admin.konten.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('<th scope="col">Urutan</th>', false);

        $createResponse = $this->actingAs($this->admin)->get(route('admin.konten.create'));
        $createResponse->assertOk();
        $createResponse->assertDontSee('Urutan Tampil');
        $createResponse->assertDontSee('name="urutan"', false);
        $createResponse->assertSee('x-data="{ selectedCategory:', false);
        $createResponse->assertSee('x-model="selectedCategory"', false);
        $createResponse->assertSee('x-show="selectedCategory === \'agenda\'"', false);
        $createResponse->assertSee('x-show="selectedCategory === \'berita\'"', false);
        $createResponse->assertSee('Jenis Kontak (contoh: Email, WhatsApp, Alamat)', false);
        $createResponse->assertSee('Detail Kontak (contoh: admin@unsap.ac.id / 0812345...)', false);
        $createResponse->assertSee('Isi Berita Lengkap', false);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.konten.edit', $item));
        $editResponse->assertOk();
        $editResponse->assertDontSee('Urutan Tampil');
        $editResponse->assertDontSee('name="urutan"', false);
        $editResponse->assertSee('x-data="{ selectedCategory: \'kontak\' }"', false);
        $editResponse->assertSee('x-model="selectedCategory"', false);
        $editResponse->assertSee('x-show="selectedCategory === \'agenda\'"', false);
        $editResponse->assertSee('x-show="selectedCategory === \'berita\'"', false);
    }

    public function test_public_pages_render_distinct_layouts_for_each_content_category(): void
    {
        ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::VISI_MISI->value,
            'judul' => 'Visi Kabinet',
            'isi_konten' => 'Mewujudkan BEM yang inklusif dan progresif.',
            'is_published' => true,
        ]);

        ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::STRUKTUR_KABINET->value,
            'judul' => 'Kementerian Dalam Negeri',
            'isi_konten' => 'Mengelola koordinasi internal antar organisasi mahasiswa.',
            'is_published' => true,
        ]);

        ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'Email Resmi',
            'isi_konten' => 'bem@unsap.ac.id',
            'is_published' => true,
        ]);

        $newsWithMedia = ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::BERITA->value,
            'judul' => 'Pelantikan Pengurus Baru',
            'isi_konten' => 'Acara pelantikan pengurus dilaksanakan di aula utama kampus.',
            'lampiran_media' => 'konten/pelantikan.jpg',
            'is_published' => true,
        ]);

        ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::AGENDA->value,
            'judul' => 'Rapat Kerja Tahunan',
            'isi_konten' => 'Pembahasan program kerja periode berjalan.',
            'tanggal_agenda' => '2026-12-20',
            'is_published' => true,
        ]);

        $home = $this->get(route('public.home'));
        $home->assertOk();
        $home->assertSee('<ul style="list-style: none;', false);
        $home->assertSee('<strong style="color: var(--navy-900);">Email Resmi:</strong>', false);
        $home->assertSee(route('public.media.show', $newsWithMedia), false);
        $home->assertSee('class="agenda-date"', false);
        $home->assertSee('20');
        $home->assertSee('class="structure-grid"', false);
        $home->assertDontSee('class="avatar-initials"', false);
        $home->assertDontSee('class="contact-grid"', false);

        $profil = $this->get(route('public.profil'));
        $profil->assertOk();
        $profil->assertSee('<strong style="color: var(--navy-900);">Email Resmi:</strong>', false);
        $profil->assertSee('class="structure-grid"', false);
        $profil->assertDontSee('class="avatar-initials"', false);
        $profil->assertDontSee('class="contact-grid"', false);
    }

    public function test_admin_can_create_and_update_content_without_urutan_field(): void
    {
        $createResponse = $this->actingAs($this->admin)->post(route('admin.konten.store'), [
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'Sekretariat BEM UNSAP',
            'isi_konten' => 'Gedung PKM Lt. 2, Jl. Angkrek Situ No. 19 Sumedang',
            'is_published' => '1',
        ]);

        $createResponse->assertRedirect(route('admin.konten.index', ['kategori' => ContentCategory::KONTAK->value]));
        $createResponse->assertSessionHasNoErrors();

        $created = ProfilBem::query()->where('judul', 'Sekretariat BEM UNSAP')->first();
        $this->assertNotNull($created);
        $this->assertSame(0, $created->urutan);

        $updateResponse = $this->actingAs($this->admin)->put(route('admin.konten.update', $created), [
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'Alamat Sekretariat BEM',
            'isi_konten' => 'Kampus 1 Universitas Sebelas April, Sumedang',
            'is_published' => '1',
        ]);

        $updateResponse->assertRedirect(route('admin.konten.edit', $created));
        $updateResponse->assertSessionHasNoErrors();

        $created->refresh();
        $this->assertSame('Alamat Sekretariat BEM', $created->judul);
        $this->assertSame('Kampus 1 Universitas Sebelas April, Sumedang', $created->isi_konten);
    }

    public function test_published_kontak_bem_renders_on_public_pages_and_footer_while_drafts_stay_hidden(): void
    {
        ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'Email Sekretariat',
            'isi_konten' => 'sekretariat.bem@unsap.ac.id',
            'is_published' => true,
        ]);

        ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'Kontak Internal Draf',
            'isi_konten' => '0812-0000-9999',
            'is_published' => false,
        ]);

        foreach ([
            route('public.home'),
            route('public.profil'),
            route('public.berita.index'),
            route('public.kalender'),
            route('public.layanan-esurat'),
            route('public.template.index'),
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('Email Sekretariat');
            $response->assertSee('sekretariat.bem@unsap.ac.id');
            $response->assertDontSee('Kontak Internal Draf');
            $response->assertDontSee('0812-0000-9999');
        }
    }

    public function test_admin_konten_index_filters_strictly_by_kategori_and_preselects_create_form(): void
    {
        $berita = ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::BERITA->value,
            'judul' => 'Berita Rapat Koordinasi',
            'isi_konten' => 'Ringkasan rapat koordinasi BEM.',
            'is_published' => true,
        ]);

        $kontak = ProfilBem::query()->create([
            'id_user' => $this->admin->id_user,
            'kategori_konten' => ContentCategory::KONTAK->value,
            'judul' => 'WhatsApp Resmi',
            'isi_konten' => '081234567890',
            'is_published' => true,
        ]);

        $beritaIndex = $this->actingAs($this->admin)->get(route('admin.konten.index', ['kategori' => 'berita']));
        $beritaIndex->assertOk();
        $beritaIndex->assertSee('<h1>Kelola Berita &amp; Pengumuman</h1>', false);
        $beritaIndex->assertSee('Berita Rapat Koordinasi');
        $beritaIndex->assertDontSee('WhatsApp Resmi');
        $beritaIndex->assertSee(route('admin.konten.create', ['kategori' => 'berita']), false);
        $beritaIndex->assertDontSee('<select id="kategori"', false);
        $beritaIndex->assertSee('aria-current="page"', false);

        $kontakIndex = $this->actingAs($this->admin)->get(route('admin.konten.index', ['kategori' => 'kontak']));
        $kontakIndex->assertOk();
        $kontakIndex->assertSee('<h1>Kelola Kontak BEM</h1>', false);
        $kontakIndex->assertSee('WhatsApp Resmi');
        $kontakIndex->assertDontSee('Berita Rapat Koordinasi');
        $kontakIndex->assertSee(route('admin.konten.create', ['kategori' => 'kontak']), false);

        $allIndex = $this->actingAs($this->admin)->get(route('admin.konten.index'));
        $allIndex->assertOk();
        $allIndex->assertSee('<h1>Kelola Semua Konten</h1>', false);
        $allIndex->assertSee('Berita Rapat Koordinasi');
        $allIndex->assertSee('WhatsApp Resmi');
        $allIndex->assertSee('<select id="kategori" name="kategori">', false);

        $createKontak = $this->actingAs($this->admin)->get(route('admin.konten.create', ['kategori' => 'kontak']));
        $createKontak->assertOk();
        $createKontak->assertSee("x-data=\"{ selectedCategory: 'kontak' }\"", false);
        $createKontak->assertSee('value="kontak" selected', false);
        $createKontak->assertSee(route('admin.konten.index', ['kategori' => 'kontak']), false);

        $this->actingAs($this->admin)
            ->delete(route('admin.konten.destroy', $kontak))
            ->assertRedirect(route('admin.konten.index', ['kategori' => 'kontak']));

        $this->actingAs($this->admin)
            ->get(route('admin.konten.berita'))
            ->assertRedirect(route('admin.konten.index', ['kategori' => 'berita']));

        $this->actingAs($this->admin)
            ->get(route('admin.konten.kalender'))
            ->assertRedirect(route('admin.konten.index', ['kategori' => 'agenda']));

        $this->assertDatabaseHas('profil_bem', ['id_profil' => $berita->id_profil]);
        $this->assertDatabaseMissing('profil_bem', ['id_profil' => $kontak->id_profil]);
    }
}
