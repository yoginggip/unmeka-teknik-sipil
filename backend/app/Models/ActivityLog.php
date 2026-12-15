<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'waktu', 'pengguna', 'aksi', 'modul', 'judul',
    ];

    public static function record(string $pengguna, string $aksi, string $modul, ?string $judul = null): self
    {
        return static::create([
            'waktu' => now(),
            'pengguna' => $pengguna,
            'aksi' => $aksi,
            'modul' => $modul,
            'judul' => mb_substr((string) ($judul ?? ''), 0, 200),
        ]);
    }
}
