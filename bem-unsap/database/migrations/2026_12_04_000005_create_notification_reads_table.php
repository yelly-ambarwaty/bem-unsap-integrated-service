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
        Schema::create('notification_reads', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->foreignId('id_user')
                ->constrained('users', 'id_user')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('id_tracking')
                ->constrained('tracking_surat', 'id_tracking')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('read_at');

            $table->primary(['id_user', 'id_tracking']);
            $table->index('id_tracking', 'idx_notif_reads_tracking');
            $table->index('read_at', 'idx_notif_reads_read_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_reads');
    }
};
