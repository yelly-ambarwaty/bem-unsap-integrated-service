<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformasiRuangan extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'informasi_ruangan';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id_info';

    /**
     * Uses tgl_diperbarui instead of default Laravel timestamps.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'nama_fakultas',
        'ketentuan_umum',
        'file_template_surat',
        'tgl_diperbarui',
        'judul_template',
        'is_published',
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
            'tgl_diperbarui' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Admin BEM user who created or updated this template record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
