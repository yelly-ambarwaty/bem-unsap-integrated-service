<?php

namespace Tests\Feature;

use App\Enums\ArchiveType;
use App\Enums\RoleName;
use App\Models\ArsipBem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArsipBemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ormawa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $adminRole = Role::query()->create([
            'nama_role' => RoleName::ADMIN->value,
            'deskripsi' => 'Admin BEM',
        ]);

        $ormawaRole = Role::query()->create([
            'nama_role' => RoleName::ORMAWA->value,
            'deskripsi' => 'Ormawa',
        ]);

        $this->admin = User::query()->create([
            'id_role' => $adminRole->id_role,
            'nama_lengkap' => 'Admin Sekretariat',
            'asal_organisasi' => 'BEM UNSAP',
            'email' => 'admin.bem.arsip@unsap.ac.id',
            'password' => Hash::make('AdminPass123'),
            'is_active' => true,
        ]);

        $this->ormawa = User::query()->create([
            'id_role' => $ormawaRole->id_role,
            'nama_lengkap' => 'Pengurus Ormawa',
            'asal_organisasi' => 'HIMA Informatika',
            'email' => 'ormawa.arsip@unsap.ac.id',
            'password' => Hash::make('OrmawaPass123'),
            'is_active' => true,
        ]);
    }

    public function test_archive_index_displays_upload_button_and_arsip_mandiri_bem_section(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.arsip.index'));

        $response->assertOk();
        $response->assertSee('+ Unggah Surat BEM');
        $response->assertSee(route('admin.arsip-bem.create'), false);
        $response->assertSee('Arsip Mandiri BEM');
    }

    public function test_admin_can_view_create_form_upload_pdf_and_download_securely(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.arsip-bem.create'))
            ->assertOk()
            ->assertSee('Formulir Arsip Surat Mandiri BEM')
            ->assertSee('action="'.route('admin.arsip-bem.store').'"', false);

        $pdfBytes = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        $pdfFile = UploadedFile::fake()->createWithContent('surat-keluar-bem.pdf', $pdfBytes);

        $storeResponse = $this->actingAs($this->admin)->post(route('admin.arsip-bem.store'), [
            'nomor_surat' => '015/BEM-UNSAP/XII/2026',
            'perihal' => 'Undangan Rapat Koordinasi Rektorat',
            'jenis_arsip' => ArchiveType::SURAT_KELUAR->value,
            'tgl_surat' => '2026-12-08',
            'file_pdf' => $pdfFile,
        ]);

        $storeResponse->assertRedirect(route('admin.arsip.index'));
        $storeResponse->assertSessionHas('status', 'Surat BEM berhasil diarsipkan.');
        $storeResponse->assertSessionHasNoErrors();

        $arsip = ArsipBem::query()->where('nomor_surat', '015/BEM-UNSAP/XII/2026')->first();
        $this->assertNotNull($arsip);
        $this->assertSame('Undangan Rapat Koordinasi Rektorat', $arsip->perihal);
        $this->assertSame(ArchiveType::SURAT_KELUAR, $arsip->jenis_arsip);
        $this->assertSame('2026-12-08', $arsip->tgl_surat->format('Y-m-d'));
        $this->assertStringStartsWith('arsip_bem/', $arsip->file_pdf);

        Storage::disk('local')->assertExists($arsip->file_pdf);

        $indexAfterUpload = $this->actingAs($this->admin)->get(route('admin.arsip.index', ['tab' => 'bem']));
        $indexAfterUpload->assertOk();
        $indexAfterUpload->assertSee('015/BEM-UNSAP/XII/2026');
        $indexAfterUpload->assertSee('Undangan Rapat Koordinasi Rektorat');
        $indexAfterUpload->assertSee(route('admin.arsip-bem.download', $arsip), false);

        $downloadResponse = $this->actingAs($this->admin)->get(route('admin.arsip-bem.download', $arsip));
        $downloadResponse->assertOk();
        $this->assertSame('application/pdf', $downloadResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));
    }

    public function test_upload_validation_rejects_non_pdf_oversized_file_and_invalid_jenis_arsip(): void
    {
        $invalidFile = UploadedFile::fake()->create('gambar.jpg', 100, 'image/jpeg');

        $this->actingAs($this->admin)
            ->from(route('admin.arsip-bem.create'))
            ->post(route('admin.arsip-bem.store'), [
                'nomor_surat' => '016/BEM-UNSAP/XII/2026',
                'perihal' => 'Uji File Non PDF',
                'jenis_arsip' => 'Jenis Salah',
                'tgl_surat' => '2026-12-08',
                'file_pdf' => $invalidFile,
            ])
            ->assertRedirect(route('admin.arsip-bem.create'))
            ->assertSessionHasErrors(['jenis_arsip', 'file_pdf']);

        $oversizedPdf = UploadedFile::fake()->create('terlalu-besar.pdf', 10241, 'application/pdf');

        $this->actingAs($this->admin)
            ->from(route('admin.arsip-bem.create'))
            ->post(route('admin.arsip-bem.store'), [
                'nomor_surat' => '017/BEM-UNSAP/XII/2026',
                'perihal' => 'Uji File Melebihi Batas',
                'jenis_arsip' => ArchiveType::SURAT_MASUK->value,
                'tgl_surat' => '2026-12-08',
                'file_pdf' => $oversizedPdf,
            ])
            ->assertRedirect(route('admin.arsip-bem.create'))
            ->assertSessionHasErrors(['file_pdf']);

        $this->assertDatabaseCount('arsip_bem', 0);
    }

    public function test_download_returns_404_for_missing_or_unsafe_paths(): void
    {
        $unsafeRecord = ArsipBem::query()->create([
            'nomor_surat' => '018/BEM-UNSAP/XII/2026',
            'perihal' => 'Path Traversal Guard',
            'jenis_arsip' => ArchiveType::SURAT_MASUK->value,
            'tgl_surat' => '2026-12-08',
            'file_pdf' => '../.env',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.arsip-bem.download', $unsafeRecord))
            ->assertNotFound();
    }

    public function test_non_admin_and_guest_cannot_access_arsip_bem_endpoints(): void
    {
        $arsip = ArsipBem::query()->create([
            'nomor_surat' => '019/BEM-UNSAP/XII/2026',
            'perihal' => 'Uji Otorisasi',
            'jenis_arsip' => ArchiveType::SURAT_MASUK->value,
            'tgl_surat' => '2026-12-08',
            'file_pdf' => 'arsip_bem/test.pdf',
        ]);

        $this->get(route('admin.arsip-bem.create'))->assertRedirect(route('login'));
        $this->post(route('admin.arsip-bem.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.arsip-bem.download', $arsip))->assertRedirect(route('login'));

        $this->actingAs($this->ormawa)->get(route('admin.arsip-bem.create'))->assertForbidden();
        $this->actingAs($this->ormawa)->post(route('admin.arsip-bem.store'), [])->assertForbidden();
        $this->actingAs($this->ormawa)->get(route('admin.arsip-bem.download', $arsip))->assertForbidden();
    }
}
