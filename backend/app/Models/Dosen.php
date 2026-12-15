<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dosen extends Model
{
    protected $table = 'dosen';

    protected $fillable = [
        'nama', 'jabatan', 'bidang', 'nidn', 'pendidikan', 'email', 'fokus', 'foto', 'status',
    ];
}
