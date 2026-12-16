<?php

namespace Tests\Feature;

use App\Mail\PesanBalasanMail;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function superToken(): string
    {
        return $this->postJson('/api/auth/login', [
            'email' => 'kaprodi.ts@unmeka.ac.id',
            'password' => 'super123',
        ])->assertOk()->json('token');
    }

    public function test_security_headers_are_present_on_api_responses(): void
    {
        $res = $this->getJson('/api/health')->assertOk();

        $res->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
    }

    public function test_blocks_fake_magic_bytes_in_image_and_pdf_uploads(): void
    {
        Storage::fake('public');
        $token = $this->superToken();

        // PHP payload yang disamarkan dengan header data:image/png;base64
        $fakePng = 'data:image/png;base64,'.base64_encode('<?php system($_GET["cmd"]); ?>');
        $this->withToken($token)->postJson('/api/admin/resources/dosen', [
            'nama' => 'Dr. Tester',
            'jabatan' => 'Dosen Tetap',
            'foto' => $fakePng,
        ])->assertStatus(422);

        // HTML XSS yang disamarkan dengan header data:application/pdf;base64
        $fakePdf = 'data:application/pdf;base64,'.base64_encode('<html><script>alert(1)</script></html>');
        $this->withToken($token)->postJson('/api/admin/resources/unduhan', [
            'judul' => 'Pedoman Palsu',
            'kat' => 'Akademik',
            'jenis' => 'PDF',
            'file' => ['nama' => 'pedoman.pdf', 'ukuran' => 38, 'data' => $fakePdf],
        ])->assertStatus(422);

        // PDF asli (magic bytes %PDF-1.4) diterima
        $realPdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $realPdf = 'data:application/pdf;base64,'.base64_encode($realPdfBytes);
        $this->withToken($token)->postJson('/api/admin/resources/unduhan', [
            'judul' => 'Pedoman Resmi',
            'kat' => 'Akademik',
            'jenis' => 'PDF',
            'file' => ['nama' => 'pedoman-resmi.pdf', 'ukuran' => strlen($realPdfBytes), 'data' => $realPdf],
        ])->assertStatus(201);
    }

    public function test_blocks_javascript_urls_path_traversal_and_attribute_injection(): void
    {
        $token = $this->superToken();

        // Lowongan dengan tautan javascript:
        $this->withToken($token)->postJson('/api/admin/resources/lowongan', [
            'posisi' => 'Site Engineer',
            'instansi' => 'PT Konstruksi',
            'lokasi' => 'Yogyakarta',
            'ringkas' => 'Lowongan site engineer proyek.',
            'tautan' => 'javascript:alert(document.cookie)',
        ])->assertStatus(422);

        // RPS dengan path traversal
        $this->withToken($token)->postJson('/api/admin/resources/rps', [
            'nama' => 'Mekanika Bahan',
            'semester' => 2,
            'sks' => 3,
            'url' => 'assets/../../.env',
        ])->assertStatus(422);

        // Berita dengan attribute breakout di kolom gambar
        $this->withToken($token)->postJson('/api/admin/resources/berita', [
            'judul' => 'Berita Uji',
            'tanggal' => '2026-12-16',
            'ringkas' => 'Ringkasan uji.',
            'isi' => 'Isi berita uji.',
            'gambar' => 'web/article-01.jpg" onerror="alert(1)',
        ])->assertStatus(422);

        // Pengaturan situs dengan URL berbahaya & WA berisi tag script
        $this->withToken($token)->putJson('/api/admin/configs/admin_pengaturan', [
            'value' => [
                'prodi' => 'Teknik Sipil',
                'daftar' => 'javascript:alert(1)',
                'wa' => '62812<script>',
            ],
        ])->assertStatus(422);
    }

    public function test_prevents_custom_cms_page_tujuan_spoofing(): void
    {
        $token = $this->superToken();

        $res = $this->withToken($token)->postJson('/api/admin/resources/halaman', [
            'judul' => 'Halaman Baru',
            'bagian' => 'Informasi',
            'status' => 'Terbit',
            'bawaan' => true,
            'tujuan' => 'javascript:alert(1)',
            'isi' => 'Konten halaman aman.',
        ])->assertStatus(201);

        $res->assertJsonPath('data.bawaan', false)
            ->assertJsonPath('data.tujuan', null);
    }

    public function test_honeypot_blocks_automated_spam_on_contact_form(): void
    {
        $this->postJson('/api/public/pesan', [
            'nama' => 'Spam Bot',
            'email' => 'bot@spam.example',
            'topik' => 'Lainnya',
            'pesan' => 'Buy cheap backlinks right now!!!',
            'website' => 'https://evil-spam.example',
        ])->assertStatus(422);

        $this->assertDatabaseCount('pesan_masuk', 0);
    }

    public function test_expired_sanctum_token_is_rejected(): void
    {
        $token = $this->superToken();
        $pat = PersonalAccessToken::first();
        $pat->forceFill(['created_at' => now()->subMinutes(500)])->save();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_login_rate_limiter_blocks_brute_force(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'admin@unmeka.ac.id',
                'password' => 'salah-terus',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'salah-terus',
        ])->assertStatus(429);
    }

    public function test_admin_can_change_own_password_and_other_tokens_are_revoked(): void
    {
        $oldDeviceToken = $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $currentToken = $this->withoutToken()->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        // Sandi lama salah ditolak
        $this->app['auth']->forgetGuards();
        $this->withToken($currentToken)->postJson('/api/auth/change-password', [
            'current_password' => 'ngawur123',
            'new_password' => 'SandiBaruKuat2026',
            'new_password_confirmation' => 'SandiBaruKuat2026',
        ])->assertStatus(422);

        // Ganti sandi sukses
        $this->withToken($currentToken)->postJson('/api/auth/change-password', [
            'current_password' => 'admin123',
            'new_password' => 'SandiBaruKuat2026',
            'new_password_confirmation' => 'SandiBaruKuat2026',
        ])->assertOk();

        // Token perangkat lama otomatis dicabut
        $this->app['auth']->forgetGuards();
        $this->withToken($oldDeviceToken)->getJson('/api/auth/me')->assertStatus(401);

        // Login dengan sandi baru berhasil
        $this->withoutToken()->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'SandiBaruKuat2026',
        ])->assertOk();
    }

    public function test_orphan_uploaded_files_are_cleaned_up_on_replace_and_delete(): void
    {
        Storage::fake('public');
        $token = $this->superToken();

        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $created = $this->withToken($token)->postJson('/api/admin/resources/dosen', [
            'nama' => 'Ir. Uji Storage, MT',
            'jabatan' => 'Dosen Tetap',
            'foto' => $png,
        ])->assertStatus(201);

        $id = $created->json('data.id');
        $firstUrl = $created->json('data.foto');
        preg_match('#/storage/(uploads/.+)$#', $firstUrl, $m1);
        Storage::disk('public')->assertExists($m1[1]);

        // Ganti foto dengan foto baru -> foto lama otomatis terhapus
        $updated = $this->withToken($token)->putJson("/api/admin/resources/dosen/{$id}", [
            'nama' => 'Ir. Uji Storage, MT',
            'jabatan' => 'Dosen Tetap',
            'foto' => $png,
        ])->assertOk();

        $secondUrl = $updated->json('data.foto');
        preg_match('#/storage/(uploads/.+)$#', $secondUrl, $m2);
        Storage::disk('public')->assertMissing($m1[1]);
        Storage::disk('public')->assertExists($m2[1]);

        // Hapus record -> foto baru ikut terhapus bersih
        $this->withToken($token)->deleteJson("/api/admin/resources/dosen/{$id}")->assertOk();
        Storage::disk('public')->assertMissing($m2[1]);
    }

    public function test_reply_dispatches_laravel_mailable_when_send_email_is_true(): void
    {
        Mail::fake();

        $sent = $this->postJson('/api/public/pesan', [
            'nama' => 'Rina Putri',
            'email' => 'rina@example.com',
            'topik' => 'Informasi akademik',
            'pesan' => 'Mohon info kurikulum terbaru Teknik Sipil UNMEKA.',
        ])->assertStatus(201);

        $id = $sent->json('data.id');
        $token = $this->superToken();

        $this->withToken($token)->postJson("/api/admin/pesan/{$id}/reply", [
            'balasan' => 'Yth. Rina, kurikulum lengkap dapat diunduh di halaman Kurikulum & RPS.',
            'send_email' => true,
        ])->assertOk();

        Mail::assertSent(PesanBalasanMail::class, fn (PesanBalasanMail $mail) => $mail->hasTo('rina@example.com'));
    }

    public function test_backup_endpoint_is_super_admin_only_and_excludes_passwords(): void
    {
        $adminToken = $this->postJson('/api/auth/login', [
            'email' => 'admin@unmeka.ac.id',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $this->withToken($adminToken)->getJson('/api/admin/backup')->assertStatus(403);

        $saToken = $this->withoutToken()->postJson('/api/auth/login', [
            'email' => 'kaprodi.ts@unmeka.ac.id',
            'password' => 'super123',
        ])->assertOk()->json('token');

        $this->app['auth']->forgetGuards();
        $res = $this->withToken($saToken)->getJson('/api/admin/backup')->assertOk();
        $raw = $res->getContent();

        $this->assertStringNotContainsString('password', $raw);
        $this->assertStringNotContainsString('remember_token', $raw);
        $res->assertJsonCount(50, 'data.rps');
    }
}
