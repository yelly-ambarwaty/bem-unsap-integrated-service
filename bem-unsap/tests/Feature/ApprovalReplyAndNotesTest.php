<?php

namespace Tests\Feature;

use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use App\Enums\RoleName;
use App\Models\Role;
use App\Models\SuratOrmawa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Tests\TestCase;

class ApprovalReplyAndNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ormawaOwner;

    private User $otherOrmawa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('esurat');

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
            'email' => 'admin.reply@unsap.ac.id',
            'password' => Hash::make('AdminPass123'),
            'is_active' => true,
        ]);

        $this->ormawaOwner = User::query()->create([
            'id_role' => $ormawaRole->id_role,
            'nama_lengkap' => 'Pengurus Pemilik',
            'asal_organisasi' => 'HIMA Informatika',
            'email' => 'pemilik@unsap.ac.id',
            'password' => Hash::make('OrmawaPass123'),
            'is_active' => true,
        ]);

        $this->otherOrmawa = User::query()->create([
            'id_role' => $ormawaRole->id_role,
            'nama_lengkap' => 'Pengurus Lain',
            'asal_organisasi' => 'UKM Musik',
            'email' => 'lain@unsap.ac.id',
            'password' => Hash::make('OrmawaPass123'),
            'is_active' => true,
        ]);
    }

    public function test_admin_can_approve_with_notes_and_reply_pdf_and_owner_can_download(): void
    {
        $sourcePath = 'user-'.$this->ormawaOwner->id_user.'/pengajuan-v1.pdf';
        Storage::disk('esurat')->put($sourcePath, $this->makeValidPdfBytes('Permohonan Kegiatan'));

        $surat = SuratOrmawa::query()->create([
            'id_user' => $this->ormawaOwner->id_user,
            'nomor_surat' => '020/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::UNDANGAN->value,
            'perihal' => 'Undangan Seminar Nasional',
            'file_surat_pdf' => $sourcePath,
            'status_terkini' => LetterStatus::DALAM_PENINJAUAN->value,
            'tgl_pengajuan' => now(),
            'current_version' => 1,
        ]);

        $showAdmin = $this->actingAs($this->admin)->get(route('admin.surat.show', $surat));
        $showAdmin->assertOk();
        $showAdmin->assertSee('enctype="multipart/form-data"', false);
        $showAdmin->assertSee('name="catatan_bem"', false);
        $showAdmin->assertSee('name="file_surat_balasan"', false);

        $replyBytes = $this->makeValidPdfBytes('Surat Balasan BEM UNSAP');
        $replyFile = UploadedFile::fake()->createWithContent('surat-balasan.pdf', $replyBytes);

        $approveResponse = $this->actingAs($this->admin)->post(route('admin.surat.setujui', $surat), [
            'expected_version' => 1,
            'catatan_bem' => 'Kami akan menghadiri acara pada pukul 09.00 WIB.',
            'file_surat_balasan' => $replyFile,
        ]);

        $approveResponse->assertRedirect(route('admin.surat.show', $surat));
        $approveResponse->assertSessionHasNoErrors();

        $surat->refresh();
        $this->assertSame(LetterStatus::DISETUJUI, $surat->status_terkini);
        $this->assertSame('Kami akan menghadiri acara pada pukul 09.00 WIB.', $surat->catatan_bem);
        $this->assertNotNull($surat->file_surat_balasan);
        $this->assertStringStartsWith('balasan/', $surat->file_surat_balasan);
        Storage::disk('esurat')->assertExists($surat->file_surat_balasan);
        Storage::disk('esurat')->assertExists($surat->file_tervalidasi_pdf);

        $ormawaShow = $this->actingAs($this->ormawaOwner)->get(route('ormawa.surat.show', $surat));
        $ormawaShow->assertOk();
        $ormawaShow->assertSee('Catatan dari BEM:');
        $ormawaShow->assertSee('Kami akan menghadiri acara pada pukul 09.00 WIB.');
        $ormawaShow->assertSee('Unduh Surat Balasan');
        $ormawaShow->assertSee(route('ormawa.surat.balasan', $surat), false);

        $downloadReply = $this->actingAs($this->ormawaOwner)->get(route('ormawa.surat.balasan', $surat));
        $downloadReply->assertOk();
        $this->assertSame('application/pdf', $downloadReply->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $downloadReply->headers->get('Content-Disposition'));

        $this->actingAs($this->otherOrmawa)
            ->get(route('ormawa.surat.balasan', $surat))
            ->assertForbidden();

        $this->actingAs($this->admin)->post(route('logout'));
        $this->get(route('ormawa.surat.balasan', $surat))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_approve_without_optional_notes_or_reply_pdf(): void
    {
        $sourcePath = 'user-'.$this->ormawaOwner->id_user.'/pengajuan-minimal.pdf';
        Storage::disk('esurat')->put($sourcePath, $this->makeValidPdfBytes('Pemberitahuan'));

        $surat = SuratOrmawa::query()->create([
            'id_user' => $this->ormawaOwner->id_user,
            'nomor_surat' => '021/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::PEMBERITAHUAN->value,
            'perihal' => 'Pemberitahuan Latihan Rutin',
            'file_surat_pdf' => $sourcePath,
            'status_terkini' => LetterStatus::DALAM_PENINJAUAN->value,
            'tgl_pengajuan' => now(),
            'current_version' => 1,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.surat.setujui', $surat), [
                'expected_version' => 1,
                'catatan_bem' => '   ',
            ])
            ->assertRedirect(route('admin.surat.show', $surat))
            ->assertSessionHasNoErrors();

        $surat->refresh();
        $this->assertSame(LetterStatus::DISETUJUI, $surat->status_terkini);
        $this->assertNull($surat->catatan_bem);
        $this->assertNull($surat->file_surat_balasan);

        $ormawaShow = $this->actingAs($this->ormawaOwner)->get(route('ormawa.surat.show', $surat));
        $ormawaShow->assertOk();
        $ormawaShow->assertDontSee('Catatan dari BEM:');
        $ormawaShow->assertDontSee('Unduh Surat Balasan');
    }

    public function test_approval_validation_rejects_non_pdf_reply_and_excessive_notes(): void
    {
        $sourcePath = 'user-'.$this->ormawaOwner->id_user.'/pengajuan-val.pdf';
        Storage::disk('esurat')->put($sourcePath, $this->makeValidPdfBytes('Test Validasi'));

        $surat = SuratOrmawa::query()->create([
            'id_user' => $this->ormawaOwner->id_user,
            'nomor_surat' => '022/HIMA-TI/XII/2026',
            'jenis_surat' => LetterCategory::UNDANGAN->value,
            'perihal' => 'Uji Validasi Balasan',
            'file_surat_pdf' => $sourcePath,
            'status_terkini' => LetterStatus::DALAM_PENINJAUAN->value,
            'tgl_pengajuan' => now(),
            'current_version' => 1,
        ]);

        $badFile = UploadedFile::fake()->create('bukan-pdf.png', 50, 'image/png');

        $this->actingAs($this->admin)
            ->from(route('admin.surat.show', $surat))
            ->post(route('admin.surat.setujui', $surat), [
                'expected_version' => 1,
                'catatan_bem' => str_repeat('a', 2001),
                'file_surat_balasan' => $badFile,
            ])
            ->assertRedirect(route('admin.surat.show', $surat))
            ->assertSessionHasErrors(['catatan_bem', 'file_surat_balasan']);

        $surat->refresh();
        $this->assertSame(LetterStatus::DALAM_PENINJAUAN, $surat->status_terkini);
    }

    private function makeValidPdfBytes(string $text): string
    {
        $pdf = new Fpdi;
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->Cell(0, 10, $text);

        return $pdf->Output('S');
    }
}
