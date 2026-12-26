<?php

use App\Enums\LetterStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('surat_ormawa', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_surat');
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('nomor_surat', 120);
            $table->string('jenis_surat', 80);
            $table->string('perihal', 255);
            $table->string('file_surat_pdf', 255);
            $table->string('status_terkini', 40)->default(LetterStatus::TERKIRIM->value);
            $table->dateTime('tgl_pengajuan');
            $table->string('file_tervalidasi_pdf', 255)->nullable();
            $table->unsignedInteger('current_version')->default(1);
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users', 'id_user')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->index('status_terkini', 'idx_surat_status');
            $table->index('jenis_surat', 'idx_surat_jenis');
            $table->index('tgl_pengajuan', 'idx_surat_tgl_pengajuan');
            $table->index('nomor_surat', 'idx_surat_nomor');
            $table->index(['id_user', 'status_terkini'], 'idx_surat_user_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_ormawa');
    }
};
