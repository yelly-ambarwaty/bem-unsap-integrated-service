<?php

namespace App\Enums;

enum LetterStatus: string
{
    case TERKIRIM = 'Terkirim';
    case DALAM_PENINJAUAN = 'Dalam Peninjauan';
    case PERLU_REVISI = 'Perlu Revisi';
    case DISETUJUI = 'Disetujui';
}
