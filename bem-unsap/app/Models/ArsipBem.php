<?php

namespace App\Models;

use App\Enums\ArchiveType;
use Illuminate\Database\Eloquent\Model;

class ArsipBem extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'arsip_bem';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nomor_surat',
        'perihal',
        'jenis_arsip',
        'tgl_surat',
        'file_pdf',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_arsip' => ArchiveType::class,
            'tgl_surat' => 'date',
        ];
    }
}
