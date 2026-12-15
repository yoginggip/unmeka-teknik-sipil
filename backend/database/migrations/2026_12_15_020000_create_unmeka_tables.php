<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('peran', 30)->default('Admin')->after('password');
            $table->string('status', 20)->default('Aktif')->after('peran');
        });

        Schema::create('berita', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('kategori', 60)->default('Kegiatan');
            $table->date('tanggal');
            $table->text('ringkas');
            $table->longText('isi');
            $table->string('gambar', 500)->nullable();
            $table->string('thumb', 500)->nullable();
            $table->json('galeri')->nullable();
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();
            $table->index(['status', 'tanggal']);
        });

        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('kategori', 60)->default('Akademik');
            $table->date('tanggal');
            $table->boolean('penting')->default(false);
            $table->longText('isi');
            $table->boolean('contoh')->default(false);
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();
            $table->index(['status', 'tanggal']);
        });

        Schema::create('lowongan', function (Blueprint $table) {
            $table->id();
            $table->string('posisi');
            $table->string('instansi');
            $table->string('jenis', 30)->default('Kerja');
            $table->string('lokasi', 120);
            $table->date('batas')->nullable();
            $table->date('tanggal')->nullable();
            $table->text('ringkas');
            $table->text('syarat')->nullable();
            $table->string('tautan', 500)->nullable();
            $table->string('logo', 500)->nullable();
            $table->string('poster', 500)->nullable();
            $table->boolean('contoh')->default(false);
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();
            $table->index(['status', 'batas']);
        });

        Schema::create('album_galeri', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('kategori', 40)->default('Kegiatan');
            $table->date('tanggal')->nullable();
            $table->text('ket')->nullable();
            $table->json('foto');
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();
            $table->index(['status', 'kategori']);
        });

        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jabatan', 100)->default('Dosen Tetap');
            $table->string('bidang', 100)->default('Teknik Sipil');
            $table->string('nidn', 40)->nullable();
            $table->string('pendidikan', 150)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('fokus')->nullable();
            $table->string('foto', 500)->nullable();
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('struktur_organisasi', function (Blueprint $table) {
            $table->id();
            $table->string('level', 80);
            $table->string('jabatan', 150);
            $table->string('nama');
            $table->string('foto', 500)->nullable();
            $table->boolean('utama')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('mata_kuliah_rps', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->nullable();
            $table->string('nama');
            $table->unsignedTinyInteger('semester');
            $table->unsignedTinyInteger('sks')->default(3);
            $table->string('bidang', 80)->default('Umum');
            $table->string('jenis', 30)->default('Wajib');
            $table->string('prasyarat', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('file_nama', 255)->nullable();
            $table->unsignedInteger('file_ukuran')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->boolean('contoh')->default(false);
            $table->timestamps();
            $table->index('semester');
        });

        Schema::create('dokumen_unduhan', function (Blueprint $table) {
            $table->id();
            $table->string('kat', 60)->default('Akademik');
            $table->string('judul');
            $table->text('ket')->nullable();
            $table->string('jenis', 30)->default('PDF');
            $table->string('url', 500)->nullable();
            $table->string('file_nama', 255)->nullable();
            $table->unsignedInteger('file_ukuran')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->boolean('contoh')->default(false);
            $table->timestamps();
        });

        Schema::create('prestasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('juara', 120);
            $table->string('lomba');
            $table->string('tim');
            $table->string('foto', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('halaman_cms', function (Blueprint $table) {
            $table->id();
            $table->boolean('bawaan')->default(false);
            $table->string('tujuan', 255)->nullable();
            $table->string('judul');
            $table->string('bagian', 60)->default('Informasi');
            $table->string('status', 20)->default('Terbit');
            $table->text('ringkas')->nullable();
            $table->longText('isi')->nullable();
            $table->date('diubah')->nullable();
            $table->timestamps();
        });

        Schema::create('pesan_masuk', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email');
            $table->string('topik', 100);
            $table->text('pesan');
            $table->date('tanggal');
            $table->boolean('baca')->default(false);
            $table->boolean('dibalas')->default(false);
            $table->text('balasan')->nullable();
            $table->date('tgl_balas')->nullable();
            $table->string('oleh_balas', 150)->nullable();
            $table->timestamps();
            $table->index(['baca', 'dibalas']);
        });

        Schema::create('site_configs', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->json('value');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('waktu')->useCurrent();
            $table->string('pengguna', 150);
            $table->string('aksi', 60);
            $table->string('modul', 80);
            $table->string('judul', 255)->nullable();
            $table->timestamps();
            $table->index('waktu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('site_configs');
        Schema::dropIfExists('pesan_masuk');
        Schema::dropIfExists('halaman_cms');
        Schema::dropIfExists('prestasi');
        Schema::dropIfExists('dokumen_unduhan');
        Schema::dropIfExists('mata_kuliah_rps');
        Schema::dropIfExists('struktur_organisasi');
        Schema::dropIfExists('dosen');
        Schema::dropIfExists('album_galeri');
        Schema::dropIfExists('lowongan');
        Schema::dropIfExists('pengumuman');
        Schema::dropIfExists('berita');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['peran', 'status']);
        });
    }
};
