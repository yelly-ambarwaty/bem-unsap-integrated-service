<?php

namespace App\Enums;

enum LetterCategory: string
{
    case UNDANGAN = 'Surat Undangan';
    case PEMBERITAHUAN = 'Surat Pemberitahuan';
    case PEMINJAMAN_INVENTARIS = 'Surat Peminjaman Barang/Inventaris BEM';
}
