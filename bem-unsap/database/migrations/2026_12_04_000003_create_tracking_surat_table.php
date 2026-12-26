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
        Schema::create('tracking_surat', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_tracking');
            $table->foreignId('id_surat')
                ->constrained('surat_ormawa', 'id_surat')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('status_tahapan', 40);
            $table->text('catatan_revisi')->nullable();
            $table->string('file_revisi_pdf', 255)->nullable();
            $table->dateTime('waktu_update');
            $table->foreignId('id_aktor')
                ->constrained('users', 'id_user')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedInteger('versi')->default(1);
            $table->string('aksi', 255);

            $table->index(['id_surat', 'waktu_update'], 'idx_tracking_surat_waktu');
            $table->index(['status_tahapan', 'waktu_update'], 'idx_tracking_status_waktu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracking_surat');
    }
};
