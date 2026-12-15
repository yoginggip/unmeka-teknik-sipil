<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = [
        'judul', 'kategori', 'tanggal', 'penting', 'isi', 'contoh', 'status',
    ];

    protected function casts(): array
    {
        return [
            'penting' => 'boolean',
            'contoh' => 'boolean',
        ];
    }
}
