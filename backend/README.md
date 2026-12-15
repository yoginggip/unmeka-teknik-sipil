# Backend Laravel + MySQL — Program Studi S1 Teknik Sipil UNMEKA

REST API berbasis **Laravel 13 + Sanctum + MySQL 8** untuk website publik dan panel administrator Program Studi S1 Teknik Sipil Universitas Nusa Megarkencana (UNMEKA).

## Konfigurasi MySQL Lokal (Port 3307)

1. Buat database di MySQL Workbench atau terminal:
   ```sql
   CREATE DATABASE unmeka_teknik_sipil CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Atur koneksi di `backend/.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3307
   DB_DATABASE=unmeka_teknik_sipil
   DB_USERNAME=root
   DB_PASSWORD=ISI_PASSWORD_MYSQL_ANDA
   ```
3. Jalankan migrasi tabel & isi data awal (50 Mata Kuliah + RPS, Dosen, Berita, Pengumuman, Lowongan, Album Galeri, Unduhan, Struktur Organisasi, Prestasi, Halaman CMS, Pengaturan, dan akun Admin):
   ```powershell
   cd backend
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve --host=127.0.0.1 --port=8000
   ```

## Daftar Tabel MySQL (14 Tabel Utama)
- `users` & `personal_access_tokens` (Autentikasi Sanctum, peran `Super Admin` / `Admin`, status `Aktif` / `Nonaktif`)
- `berita`, `pengumuman`, `lowongan`, `album_galeri`, `dosen` (semua mendukung status `Aktif` / `Nonaktif`)
- `struktur_organisasi`, `mata_kuliah_rps`, `dokumen_unduhan`, `prestasi`, `halaman_cms`
- `pesan_masuk` (kotak masuk formulir Kontak + status baca & balasan)
- `site_configs` (pengaturan website, profil/misi, TA, profil lulusan & CPL, lab, biaya PMB, bagan struktur, tata letak dasbor)
- `activity_logs` (log aktivitas seluruh perubahan admin)

## Migrasi ke Hosting Kampus / Produksi
1. Upload folder `backend/` ke server PHP 8.3+ & MySQL 8 (cPanel/VPS).
2. Sesuaikan `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, kredensial MySQL hosting, `CORS_ALLOWED_ORIGINS=https://sipil.unmeka.ac.id`).
3. Jalankan `php artisan migrate --seed`, `php artisan storage:link`, dan `php artisan config:cache`.
4. Pada halaman frontend produksi, tambahkan `<meta name="unmeka-api" content="https://api.sipil.unmeka.ac.id/api">` (atau set `window.UNMEKA_API`).
5. Hapus kotak demo prototipe pada `admin/index.html` dan ganti kata sandi default Super Admin & Admin melalui menu **Akun Admin**.
