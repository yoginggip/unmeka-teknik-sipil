<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlbumGaleri extends Model
{
    protected $table = 'album_galeri';

    protected $fillable = [
        'judul', 'kategori', 'tanggal', 'ket', 'foto', 'status',
    ];

    protected function casts(): array
    {
        return [
            'foto' => 'array',
        ];
    }
}
