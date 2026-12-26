<?php

namespace App\Enums;

enum ContentCategory: string
{
    case VISI_MISI = 'visi_misi';
    case STRUKTUR_KABINET = 'struktur_kabinet';
    case KONTAK = 'kontak';
    case BERITA = 'berita';
    case AGENDA = 'agenda';
}
