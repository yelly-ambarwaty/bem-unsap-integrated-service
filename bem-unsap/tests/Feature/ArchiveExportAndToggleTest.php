<?php

namespace Tests\Feature;

use App\Enums\ArchiveType;
use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Models\ArsipBem;
use App\Models\Role;
use App\Models\SuratOrmawa;
use App\Models\TrackingSurat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ArchiveExportAndToggleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ormawa;

    protected function setUp(): void
    {
        parent::setUp();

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
            'email' => 'admin.archive@unsap.ac.id',
            'password' => Hash::make('AdminPass123'),
            'is_active' => true,
        ]);

        $this->ormawa = User::query()->create([
            'id_role' => $ormawaRole->id_role,
            'nama_lengkap' => 'Pengurus HIMA',
            'asal_organisasi' => 'HIMA Informatika, UNSAP',
            'email' => 'hima.ti@unsap.ac.id',
            'password' => Hash::make('OrmawaPass123'),
            'is_active' => true,
        ]);
    }

    public function test_csv_export_uses_utf8_bom_content_type_and_quotes_commas_cleanly(): void
    {
        SuratOrmawa::query()->create([
            'id_user' => $this->ormawa->id_user,
            'nomor_surat' => '001/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::UNDANGAN->value,
            'perihal' => 'Undangan Rapat, Koordinasi & Evaluasi',
            'file_surat_pdf' => 'user-1/sample.pdf',
            'status_terkini' => LetterStatus::TERKIRIM->value,
            'tgl_pengajuan' => now(),
            'is_archived' => true,
            'catatan_bem' => 'Siap hadir, terima kasih',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.arsip.export-csv'));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $withoutBom = substr($content, 3);
        $this->assertStringContainsString('"Undangan Rapat, Koordinasi & Evaluasi"', $withoutBom);
        $this->assertStringContainsString('"HIMA Informatika, UNSAP"', $withoutBom);
        $this->assertStringContainsString('"Siap hadir, terima kasih"', $withoutBom);

        $lines = array_values(array_filter(explode("\n", trim($withoutBom))));
        $this->assertCount(2, $lines);

        $headerCols = str_getcsv($lines[0], ';', '"', '');
        $dataCols = str_getcsv($lines[1], ';', '"', '');
        $this->assertCount(13, $headerCols);
        $this->assertCount(count($headerCols), $dataCols);
        $this->assertSame('Undangan Rapat, Koordinasi & Evaluasi', $dataCols[3]);
        $this->assertSame('HIMA Informatika, UNSAP', $dataCols[4]);
        $this->assertSame('Diarsipkan', $dataCols[9]);
        $this->assertSame('Siap hadir, terima kasih', $dataCols[11]);
    }

    public function test_admin_can_toggle_archive_status_and_filter_active_vs_archived_letters(): void
    {
        $activeLetter = SuratOrmawa::query()->create([
            'id_user' => $this->ormawa->id_user,
            'nomor_surat' => '002/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::PEMBERITAHUAN->value,
            'perihal' => 'Perihal Surat Aktif Pertama',
            'file_surat_pdf' => 'user-1/active.pdf',
            'status_terkini' => LetterStatus::TERKIRIM->value,
            'tgl_pengajuan' => now(),
            'is_archived' => false,
        ]);

        $archivedLetter = SuratOrmawa::query()->create([
            'id_user' => $this->ormawa->id_user,
            'nomor_surat' => '003/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::UNDANGAN->value,
            'perihal' => 'Perihal Surat Lama Diarsipkan',
            'file_surat_pdf' => 'user-1/archived.pdf',
            'status_terkini' => LetterStatus::DISETUJUI->value,
            'tgl_pengajuan' => now()->subDay(),
            'is_archived' => true,
        ]);

        TrackingSurat::query()->create([
            'id_surat' => $activeLetter->id_surat,
            'status_tahapan' => LetterStatus::TERKIRIM->value,
            'waktu_update' => now(),
            'id_aktor' => $this->ormawa->id_user,
            'versi' => 1,
            'aksi' => 'Mengajukan surat baru',
        ]);

        $manualArchive = ArsipBem::query()->create([
            'nomor_surat' => '099/BEM-UNSAP/XII/2026',
            'perihal' => 'Arsip Manual BEM Mandiri',
            'jenis_arsip' => ArchiveType::SURAT_KELUAR->value,
            'tgl_surat' => '2026-12-09',
            'file_pdf' => 'arsip_bem/manual.pdf',
        ]);

        $suratIndex = $this->actingAs($this->admin)->get(route('admin.surat.index'));
        $suratIndex->assertOk();
        $suratIndex->assertSee('Perihal Surat Aktif Pertama');
        $suratIndex->assertSee('Arsipkan');
        $suratIndex->assertDontSee('Perihal Surat Lama Diarsipkan');

        $arsipPage = $this->actingAs($this->admin)->get(route('admin.arsip.index'));
        $arsipPage->assertOk();
        $arsipPage->assertSee('Surat Ormawa (Diarsipkan) (1)');
        $arsipPage->assertSee('Arsip Mandiri BEM (1)');
        $arsipPage->assertSee('Perihal Surat Lama Diarsipkan');
        $arsipPage->assertSee('Arsip Manual BEM Mandiri');
        $arsipPage->assertDontSee('Perihal Surat Aktif Pertama');
        $arsipPage->assertDontSee('name="arsip"', false);
        $arsipPage->assertSee('class="btn btn--ghost-dark btn--sm">Batal Arsipkan</button>', false);
        $arsipPage->assertViewHas('letters', fn ($letters) => $letters->total() === 1 && $letters->first()->is_archived === true);
        $arsipPage->assertViewHas('bemArchives', fn ($bemArchives) => $bemArchives->total() === 1 && $bemArchives->first() instanceof ArsipBem && $bemArchives->first()->id === $manualArchive->id);

        $this->actingAs($this->admin)
            ->from(route('admin.surat.index'))
            ->patch(route('admin.surat.archive', $activeLetter))
            ->assertRedirect(route('admin.surat.index'))
            ->assertSessionHas('status_success');

        $activeLetter->refresh();
        $this->assertTrue($activeLetter->is_archived);
        $this->assertDatabaseHas('surat_ormawa', ['id_surat' => $activeLetter->id_surat]);
        $this->assertDatabaseHas('tracking_surat', ['id_surat' => $activeLetter->id_surat]);

        $this->actingAs($this->admin)->get(route('admin.surat.index'))
            ->assertOk()
            ->assertDontSee('Perihal Surat Aktif Pertama');

        $this->actingAs($this->admin)->get(route('admin.arsip.index'))
            ->assertOk()
            ->assertSee('Surat Ormawa (Diarsipkan) (2)')
            ->assertSee('Perihal Surat Aktif Pertama');

        $this->actingAs($this->admin)
            ->from(route('admin.arsip.index'))
            ->patch(route('admin.surat.archive', $activeLetter))
            ->assertRedirect(route('admin.arsip.index'))
            ->assertSessionHas('status_success');

        $activeLetter->refresh();
        $this->assertFalse($activeLetter->is_archived);

        $this->actingAs($this->admin)->get(route('admin.arsip.index'))
            ->assertOk()
            ->assertSee('Surat Ormawa (Diarsipkan) (1)')
            ->assertDontSee('Perihal Surat Aktif Pertama');

        $this->actingAs($this->admin)->get(route('admin.surat.index'))
            ->assertOk()
            ->assertSee('Perihal Surat Aktif Pertama');
    }

    public function test_non_admin_and_guest_cannot_toggle_archive(): void
    {
        $letter = SuratOrmawa::query()->create([
            'id_user' => $this->ormawa->id_user,
            'nomor_surat' => '004/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::UNDANGAN->value,
            'perihal' => 'Uji Akses Arsip',
            'file_surat_pdf' => 'user-1/auth.pdf',
            'status_terkini' => LetterStatus::TERKIRIM->value,
            'tgl_pengajuan' => now(),
            'is_archived' => false,
        ]);

        $this->patch(route('admin.surat.archive', $letter))->assertRedirect(route('login'));

        $this->actingAs($this->ormawa)
            ->patch(route('admin.surat.archive', $letter))
            ->assertForbidden();
    }
}
