<?php

namespace App\Models;

use App\Enums\ContentCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilBem extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'profil_bem';

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id_profil';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'kategori_konten',
        'judul',
        'isi_konten',
        'tanggal_agenda',
        'lampiran_media',
        'is_published',
        'urutan',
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
            'kategori_konten' => ContentCategory::class,
            'tanggal_agenda' => 'date',
            'is_published' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /**
     * Admin BEM user who created or owns this content record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
