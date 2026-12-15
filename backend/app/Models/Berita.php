<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Berita extends Model
{
    protected $table = 'berita';

    protected $fillable = [
        'judul', 'kategori', 'tanggal', 'ringkas', 'isi', 'gambar', 'thumb', 'galeri', 'status',
    ];

    protected function casts(): array
    {
        return [
            'galeri' => 'array',
        ];
    }
}
