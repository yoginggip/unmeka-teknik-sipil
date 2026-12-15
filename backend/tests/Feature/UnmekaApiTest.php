<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnmekaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_bootstrap_returns_all_seeded_collections(): void
    {
        $res = $this->getJson('/api/bootstrap')->assertOk();

        $res->assertJsonCount(4, 'admin_berita')
            ->assertJsonCount(4, 'admin_pengumuman')
            ->assertJsonCount(4, 'admin_lowongan')
            ->assertJsonCount(7, 'admin_galeri')
            ->assertJsonCount(5, 'admin_dosen')
            ->assertJsonCount(50, 'admin_rps')
            ->assertJsonCount(8, 'admin_unduhan')
            ->assertJsonCount(4, 'admin_prestasi')
            ->assertJsonCount(4, 'admin_halaman');
    }

    public function test_auth_rbac_and_inactive_account_enforcement(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'salah',
        ])->assertStatus(401);

        $adminLogin = $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'admin123',
        ])->assertOk();
        $adminToken = $adminLogin->json('token');

        // Admin biasa ditolak akses Super Admin
        $this->withToken($adminToken)->getJson('/api/admin/users')->assertStatus(403);
        $this->withToken($adminToken)->getJson('/api/admin/logs')->assertStatus(403);

        // Super Admin bisa akses & nonaktifkan akun Admin
        $saLogin = $this->withoutToken()->postJson('/api/auth/login', [
            'email' => 'kaprodi.ts@unmeka.ac.id',
            'password' => 'super123',
        ])->assertOk();
        $saToken = $saLogin->json('token');

        $this->app['auth']->forgetGuards();
        $users = $this->withToken($saToken)->getJson('/api/admin/users')->assertOk()->json('data');
        $adminUser = collect($users)->firstWhere('email', 'admin@unmeka.ac.id');

        $this->withToken($saToken)
            ->patchJson("/api/admin/users/{$adminUser['id']}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.status', 'Nonaktif');

        // Login akun nonaktif ditolak
        $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'admin123',
        ])->assertStatus(403);
    }

    public function test_crud_toggle_status_and_image_storage(): void
    {
        Storage::fake('public');

        $token = $this->postJson('/api/auth/login', [
            'email' => 'kaprodi.ts@unmeka.ac.id',
            'password' => 'super123',
        ])->json('token');

        // 1x1 transparent PNG data URL
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $created = $this->withToken($token)->postJson('/api/admin/resources/galeri', [
            'judul' => 'Uji Lab Beton 2026',
            'kategori' => 'Fasilitas',
            'ket' => 'Dokumentasi praktikum beton.',
            'foto' => [[$png, 'Uji tekan silinder']],
        ])->assertStatus(201);

        $id = $created->json('data.id');
        $savedSrc = $created->json('data.foto.0.0');
        $this->assertStringContainsString('/storage/uploads/galeri/', $savedSrc);

        // Sebelum dinonaktifkan: 8 album di publik
        $this->getJson('/api/bootstrap')->assertJsonCount(8, 'admin_galeri');

        // Nonaktifkan album -> hilang dari publik, tetap ada di admin
        $this->withToken($token)
            ->patchJson("/api/admin/resources/galeri/{$id}/toggle-status")
            ->assertOk()
            ->assertJsonPath('data.status', 'Nonaktif');

        $this->getJson('/api/bootstrap')->assertJsonCount(7, 'admin_galeri');
        $this->withToken($token)->getJson('/api/admin/bootstrap')->assertJsonCount(8, 'admin_galeri');
    }

    public function test_public_contact_message_and_admin_reply(): void
    {
        $sent = $this->postJson('/api/public/pesan', [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'topik' => 'Informasi pendaftaran',
            'pesan' => 'Halo, saya ingin menanyakan jadwal pendaftaran gelombang 2 Teknik Sipil.',
        ])->assertStatus(201);

        $id = $sent->json('data.id');

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'admin123',
        ])->json('token');

        $this->withToken($token)->patchJson("/api/admin/pesan/{$id}/read")
            ->assertOk()
            ->assertJsonPath('data.baca', true);

        $this->withToken($token)->postJson("/api/admin/pesan/{$id}/reply", [
            'balasan' => 'Terima kasih Budi, pendaftaran gelombang 2 dibuka bulan depan.',
        ])->assertOk()
            ->assertJsonPath('data.dibalas', true);
    }
}
