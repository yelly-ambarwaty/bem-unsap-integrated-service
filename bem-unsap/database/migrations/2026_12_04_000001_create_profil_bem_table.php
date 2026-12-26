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
        Schema::create('profil_bem', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id('id_profil');
            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('kategori_konten', 50);
            $table->string('judul', 255);
            $table->text('isi_konten');
            $table->date('tanggal_agenda')->nullable();
            $table->string('lampiran_media', 255)->nullable();
            $table->boolean('is_published')->default(true);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->index(['kategori_konten', 'is_published', 'urutan'], 'idx_profil_kategori_pub_urutan');
            $table->index('tanggal_agenda', 'idx_profil_tanggal_agenda');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profil_bem');
    }
};
