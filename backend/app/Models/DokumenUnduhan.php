<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokumenUnduhan extends Model
{
    protected $table = 'dokumen_unduhan';

    protected $fillable = [
        'kat', 'judul', 'ket', 'jenis', 'url', 'file_nama', 'file_ukuran', 'file_path', 'contoh',
    ];

    protected function casts(): array
    {
        return [
            'file_ukuran' => 'integer',
            'contoh' => 'boolean',
        ];
    }

    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'kat' => $this->kat,
            'judul' => $this->judul,
            'ket' => $this->ket ?? '',
            'jenis' => $this->jenis,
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
