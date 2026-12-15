<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MataKuliahRps extends Model
{
    protected $table = 'mata_kuliah_rps';

    protected $fillable = [
        'kode', 'nama', 'semester', 'sks', 'bidang', 'jenis',
        'prasyarat', 'url', 'file_nama', 'file_ukuran', 'file_path', 'contoh',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'sks' => 'integer',
            'file_ukuran' => 'integer',
            'contoh' => 'boolean',
        ];
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode ?? '',
            'nama' => $this->nama,
            'semester' => $this->semester,
            'sks' => $this->sks,
            'bidang' => $this->bidang,
            'jenis' => $this->jenis,
            'prasyarat' => $this->prasyarat ?? '',
            'url' => $this->url ?? '',
            'file' => $this->file_path ? [
                'nama' => $this->file_nama,
                'ukuran' => $this->file_ukuran ?? 0,
                'data' => $this->file_path,
            ] : null,
            'contoh' => (bool) $this->contoh,
        ];
    }
}
