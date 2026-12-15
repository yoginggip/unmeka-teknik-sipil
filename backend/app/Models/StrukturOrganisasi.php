<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StrukturOrganisasi extends Model
{
    protected $table = 'struktur_organisasi';

    protected $fillable = [
        'level', 'jabatan', 'nama', 'foto', 'utama', 'urutan',
    ];

    protected function casts(): array
    {
        return [
            'utama' => 'boolean',
            'urutan' => 'integer',
        ];
    }
}
