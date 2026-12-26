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
        Schema::table('surat_ormawa', function (Blueprint $table) {
            $table->boolean('is_archived')->default(false)->after('approved_by');
            $table->text('catatan_bem')->nullable()->after('is_archived');
            $table->string('file_surat_balasan', 255)->nullable()->after('catatan_bem');

            $table->index('is_archived', 'idx_surat_is_archived');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_ormawa', function (Blueprint $table) {
            $table->dropIndex('idx_surat_is_archived');
            $table->dropColumn([
                'is_archived',
                'catatan_bem',
                'file_surat_balasan',
            ]);
        });
    }
};
