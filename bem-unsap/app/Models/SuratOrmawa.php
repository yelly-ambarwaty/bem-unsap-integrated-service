<?php

namespace App\Models;

use App\Enums\LetterCategory;
use App\Enums\LetterStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratOrmawa extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'surat_ormawa';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id_surat';

    /**
     * Uses tgl_pengajuan and approved_at instead of default Laravel timestamps.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'nomor_surat',
        'jenis_surat',
        'perihal',
        'file_surat_pdf',
        'status_terkini',
        'tgl_pengajuan',
        'file_tervalidasi_pdf',
        'current_version',
        'approved_at',
        'approved_by',
        'is_archived',
        'catatan_bem',
        'file_surat_balasan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'jenis_surat' => LetterCategory::class,
            'status_terkini' => LetterStatus::class,
            'tgl_pengajuan' => 'datetime',
            'current_version' => 'integer',
            'approved_at' => 'datetime',
            'approved_by' => 'integer',
            'is_archived' => 'boolean',
        ];
    }

    /**
     * Organization user who submitted this letter.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Admin BEM user who approved this letter, if approved.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'id_user');
    }

    /**
     * Append-only chronological tracking history entries for this letter.
     */
    public function trackingSurat(): HasMany
    {
        return $this->hasMany(TrackingSurat::class, 'id_surat', 'id_surat')
            ->orderBy('waktu_update')
            ->orderBy('id_tracking');
    }
}
