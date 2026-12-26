<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TrackingSurat extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'tracking_surat';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id_tracking';

    /**
     * Uses waktu_update instead of default Laravel timestamps.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_surat',
        'status_tahapan',
        'catatan_revisi',
        'file_revisi_pdf',
        'waktu_update',
        'id_aktor',
        'versi',
        'aksi',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_surat' => 'integer',
            'status_tahapan' => LetterStatus::class,
            'waktu_update' => 'datetime',
            'id_aktor' => 'integer',
            'versi' => 'integer',
        ];
    }

    /**
     * Parent letter for this tracking entry.
     */
    public function suratOrmawa(): BelongsTo
    {
        return $this->belongsTo(SuratOrmawa::class, 'id_surat', 'id_surat');
    }

    /**
     * User who performed the action recorded by this tracking entry.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_aktor', 'id_user');
    }

    /**
     * Users who have read the notification derived from this tracking entry.
     */
    public function readByUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'notification_reads',
            'id_tracking',
            'id_user',
            'id_tracking',
            'id_user'
        )->withPivot('read_at');
    }
}
