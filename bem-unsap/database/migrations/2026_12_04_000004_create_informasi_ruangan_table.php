<?php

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
        Schema::create('informasi_ruangan', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_info');
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('nama_fakultas', 150);
            $table->text('ketentuan_umum');
            $table->string('file_template_surat', 255);
            $table->dateTime('tgl_diperbarui');
            $table->string('judul_template', 255);
            $table->boolean('is_published')->default(true);

            $table->index(['is_published', 'nama_fakultas'], 'idx_ruangan_pub_fakultas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('informasi_ruangan');
    }
};
