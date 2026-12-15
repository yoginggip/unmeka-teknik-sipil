<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lowongan extends Model
{
    protected $table = 'lowongan';

    protected $fillable = [
        'posisi', 'instansi', 'jenis', 'lokasi', 'batas', 'tanggal',
        'ringkas', 'syarat', 'tautan', 'logo', 'poster', 'contoh', 'status',
    ];

    protected function casts(): array
    {
        return [
            'contoh' => 'boolean',
        ];
    }
}
