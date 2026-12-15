<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HalamanCms extends Model
{
    protected $table = 'halaman_cms';

    protected $fillable = [
        'bawaan', 'tujuan', 'judul', 'bagian', 'status', 'ringkas', 'isi', 'diubah',
    ];

    protected function casts(): array
    {
        return [
            'bawaan' => 'boolean',
        ];
    }
}
