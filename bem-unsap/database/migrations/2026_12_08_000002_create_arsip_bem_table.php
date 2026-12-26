<?php

use App\Enums\ArchiveType;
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
        Schema::create('arsip_bem', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('nomor_surat', 120);
            $table->string('perihal', 255);
            $table->enum('jenis_arsip', [
                ArchiveType::SURAT_MASUK->value,
                ArchiveType::SURAT_KELUAR->value,
            ]);
            $table->date('tgl_surat');
            $table->string('file_pdf', 255);
            $table->timestamps();

            $table->index('jenis_arsip', 'idx_arsip_bem_jenis');
            $table->index('tgl_surat', 'idx_arsip_bem_tgl_surat');
            $table->index('nomor_surat', 'idx_arsip_bem_nomor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arsip_bem');
    }
};
