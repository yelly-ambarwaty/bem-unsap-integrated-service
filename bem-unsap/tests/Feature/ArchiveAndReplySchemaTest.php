<?php

namespace Tests\Feature;

use App\Enums\ArchiveType;
use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Models\ArsipBem;
use App\Models\Role;
use App\Models\SuratOrmawa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArchiveAndReplySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_surat_ormawa_has_archive_and_reply_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('surat_ormawa', [
            'is_archived',
            'catatan_bem',
            'file_surat_balasan',
        ]));

        $role = Role::query()->create([
            'nama_role' => RoleName::ORMAWA->value,
            'deskripsi' => 'Ormawa',
        ]);

        $user = User::query()->create([
            'id_role' => $role->id_role,
            'nama_lengkap' => 'Pengurus Test',
            'asal_organisasi' => 'HIMA SI',
            'email' => 'hima.si@unsap.ac.id',
            'password' => Hash::make('Secret123'),
            'is_active' => true,
        ]);

        $surat = SuratOrmawa::query()->create([
            'id_user' => $user->id_user,
            'nomor_surat' => '001/HIMA-SI/XII/2026',
            'jenis_surat' => LetterCategory::UNDANGAN->value,
            'perihal' => 'Undangan Seminar',
            'file_surat_pdf' => 'surat/sample.pdf',
            'status_terkini' => LetterStatus::TERKIRIM->value,
            'tgl_pengajuan' => now(),
        ]);

        $surat->refresh();
        $this->assertFalse($surat->is_archived);
        $this->assertNull($surat->catatan_bem);
        $this->assertNull($surat->file_surat_balasan);

        $surat->update([
            'is_archived' => true,
            'catatan_bem' => 'Kami akan menghadiri acara tersebut.',
            'file_surat_balasan' => 'surat/balasan-001.pdf',
        ]);

        $surat->refresh();
        $this->assertTrue($surat->is_archived);
        $this->assertSame('Kami akan menghadiri acara tersebut.', $surat->catatan_bem);
        $this->assertSame('surat/balasan-001.pdf', $surat->file_surat_balasan);
    }

    public function test_arsip_bem_table_and_model_work_as_expected(): void
    {
        $this->assertTrue(Schema::hasColumns('arsip_bem', [
            'id',
            'nomor_surat',
            'perihal',
            'jenis_arsip',
            'tgl_surat',
            'file_pdf',
            'created_at',
            'updated_at',
        ]));

        $arsip = ArsipBem::query()->create([
            'nomor_surat' => '010/BEM-UNSAP/XII/2026',
            'perihal' => 'Surat Keluar Undangan Musyawarah',
            'jenis_arsip' => 'Surat Keluar',
            'tgl_surat' => '2026-12-08',
            'file_pdf' => 'arsip-bem/010.pdf',
        ]);

        $arsip->refresh();
        $this->assertSame(ArchiveType::SURAT_KELUAR, $arsip->jenis_arsip);
        $this->assertSame('2026-12-08', $arsip->tgl_surat->format('Y-m-d'));
        $this->assertSame('arsip-bem/010.pdf', $arsip->file_pdf);
        $this->assertNotNull($arsip->created_at);
        $this->assertNotNull($arsip->updated_at);
    }
}
