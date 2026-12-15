<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanMasuk extends Model
{
    protected $table = 'pesan_masuk';

    protected $fillable = [
        'nama', 'email', 'topik', 'pesan', 'tanggal',
        'baca', 'dibalas', 'balasan', 'tgl_balas', 'oleh_balas',
    ];

    protected function casts(): array
    {
        return [
            'baca' => 'boolean',
            'dibalas' => 'boolean',
        ];
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'email' => $this->email,
            'topik' => $this->topik,
            'pesan' => $this->pesan,
            'tanggal' => $this->tanggal,
            'baca' => (bool) $this->baca,
            'dibalas' => (bool) $this->dibalas,
            'balasan' => $this->balasan ?? '',
            'tglBalas' => $this->tgl_balas ?? '',
            'olehBalas' => $this->oleh_balas ?? '',
        ];
    }
}
